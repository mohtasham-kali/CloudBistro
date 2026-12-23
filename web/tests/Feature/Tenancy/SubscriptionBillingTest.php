<?php

namespace Tests\Feature\Tenancy;

use App\Models\FeaturePackage;
use App\Models\PackageFeature;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Http\Controllers\Frontend\TenantSubscriptionController;
use App\Support\Tenancy\TenantContext;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Services\MenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    private PlatformAdmin $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = PlatformAdmin::create([
            'name' => 'Billing Operator',
            'email' => 'billing@example.test',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);
        $this->operator->refresh();
        $this->actingAs($this->operator, 'platform_admin');
    }

    public function test_super_admin_can_reset_restaurant_admin_password_and_set_a_hashed_unique_pin(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Access', 'slug' => 'cafe-access', 'status' => Tenant::STATUS_ACTIVE]);
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
        $registrar->setPermissionsTeamId($tenant->id);
        try {
            $role = Role::create([$teamKey => $tenant->id, 'name' => 'Owner', 'guard_name' => 'web']);
            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => 'Cafe Owner',
                'email' => 'owner@cafe-access.test',
                'username' => 'cafe-owner',
                'password' => Hash::make('OldRestaurantPassword!2026'),
                'branch_id' => 0,
                'is_guest' => 0,
                'status' => 5,
            ]);
            $user->assignRole($role);
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }

        $newPassword = 'NewRestaurantPassword!2026';
        $this->put("/platform/restaurants/{$tenant->id}/administrators/{$user->id}/credentials", [
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
            'pin' => '482619',
        ])->assertSessionHas('status');

        $updated = User::withoutGlobalScopes()->findOrFail($user->id);
        $this->assertTrue(Hash::check($newPassword, $updated->password));
        $this->assertTrue(Hash::check('482619', $updated->login_pin_hash));
        $this->assertSame(hash_hmac('sha256', '482619', (string) config('app.key')), $updated->login_pin_lookup);
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'tenant.user.credentials_reset',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_super_admin_can_create_a_package_with_feature_entitlements(): void
    {
        $this->post('/platform/billing/packages', [
            'name' => 'Growth',
            'slug' => 'growth',
            'description' => 'Growing restaurant plan',
            'price' => 4500,
            'currency' => 'PKR',
            'billing_period' => 'monthly',
            'grace_period_days' => 5,
            'is_active' => 1,
            'sort_order' => 1,
            'features' => [
                ['key' => 'pos', 'label' => 'Point of sale', 'enabled' => 1],
                ['key' => 'analytics', 'label' => 'Analytics', 'enabled' => 0],
            ],
        ])->assertRedirect();

        $package = FeaturePackage::where('slug', 'growth')->firstOrFail();
        $this->assertDatabaseHas('package_features', [
            'feature_package_id' => $package->id,
            'feature_key' => 'pos',
            'is_enabled' => true,
        ]);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'billing.package.created']);
    }

    public function test_approving_payment_activates_subscription_and_records_reviewer(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe One', 'slug' => 'cafe-one', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create([
            'name' => 'Growth', 'slug' => 'growth', 'price' => 4500,
            'currency' => 'PKR', 'billing_period' => 'monthly', 'grace_period_days' => 7,
            'is_active' => true,
        ]);
        PackageFeature::create([
            'feature_package_id' => $package->id, 'feature_key' => 'pos',
            'label' => 'Point of sale', 'is_enabled' => true,
        ]);
        $subscription = TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'pending',
        ]);
        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id, 'tenant_subscription_id' => $subscription->id,
            'payment_channel' => 'easypaisa', 'transaction_reference' => 'EP-12345',
            'amount' => 4500, 'currency' => 'PKR', 'paid_at' => now(),
            'proof_disk' => 'local', 'proof_path' => 'subscription-proofs/1/proof.png',
            'status' => 'pending',
        ]);

        $this->post("/platform/billing/payments/{$payment->id}/approve")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('subscription_payments', [
            'id' => $payment->id, 'status' => 'approved', 'reviewed_by' => $this->operator->id,
        ]);
        $this->assertDatabaseHas('tenant_subscriptions', [
            'id' => $subscription->id, 'status' => 'active', 'approved_by' => $this->operator->id,
        ]);
        $this->assertSame('Growth', $tenant->fresh()->assigned_plan_name);
        $this->assertSame('active', $tenant->fresh()->subscription_status);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'billing.payment.approved', 'tenant_id' => $tenant->id]);
    }

    public function test_super_admin_can_assign_a_plan_as_an_audited_manual_override(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Assigned', 'slug' => 'cafe-assigned', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create([
            'name' => 'Growth Manual', 'slug' => 'growth-manual', 'price' => 5000,
            'currency' => 'PKR', 'billing_period' => 'monthly', 'grace_period_days' => 5,
            'is_active' => true,
        ]);
        PackageFeature::create([
            'feature_package_id' => $package->id, 'feature_key' => 'pos',
            'label' => 'Point of sale', 'is_enabled' => true,
        ]);

        $this->post("/platform/restaurants/{$tenant->id}/assign-plan", [
            'package_id' => $package->id,
            'reason' => 'Contractual complimentary onboarding month.',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('tenant_subscriptions', [
            'tenant_id' => $tenant->id,
            'feature_package_id' => $package->id,
            'status' => 'active',
            'approved_by' => $this->operator->id,
        ]);
        $this->assertSame('Growth Manual', $tenant->fresh()->assigned_plan_name);
        $this->assertDatabaseMissing('subscription_payments', ['tenant_id' => $tenant->id]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'billing.plan.manually_assigned',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_custom_tenant_assignment_persists_price_and_feature_overrides(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Custom', 'slug' => 'cafe-custom', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Base Growth', 'slug' => 'base-growth-custom', 'price' => 5000, 'currency' => 'PKR', 'billing_period' => 'monthly', 'is_active' => true]);
        $this->post("/platform/restaurants/{$tenant->id}/assign-plan", [
            'package_id' => $package->id,
            'custom_name' => 'Cafe Gold',
            'custom_price' => '7250.50',
            'custom_currency' => 'PKR',
            'features' => [
                'pos' => ['enabled' => 1],
                'analytics' => ['enabled' => 1],
                'online_orders' => ['enabled' => 0],
            ],
            'reason' => 'Negotiated restaurant contract override.',
        ])->assertSessionHas('status');

        $subscription = TenantSubscription::where('tenant_id', $tenant->id)->where('status', 'active')->firstOrFail();
        $this->assertSame('Cafe Gold', $subscription->package_name_snapshot);
        $this->assertSame('7250.50', $subscription->price_snapshot);
        $this->assertSame('PKR', $subscription->currency_snapshot);
        $this->assertTrue($subscription->is_custom_assignment);
        $this->assertTrue($subscription->feature_snapshot['analytics']['enabled']);
        $this->assertFalse($subscription->feature_snapshot['online_orders']['enabled']);
        $this->assertSame('Cafe Gold', $tenant->fresh()->assigned_plan_name);
        $this->assertDatabaseHas('platform_audit_logs', ['action' => 'billing.plan.manually_assigned', 'tenant_id' => $tenant->id]);
        $this->assertDatabaseMissing('subscription_payments', ['tenant_id' => $tenant->id]);
    }

    public function test_manual_plan_assignment_is_blocked_while_a_payment_request_is_pending(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Pending', 'slug' => 'cafe-pending', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Growth Pending', 'slug' => 'growth-pending', 'price' => 5000, 'currency' => 'PKR']);
        TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'pending',
        ]);

        $this->post("/platform/restaurants/{$tenant->id}/assign-plan", [
            'package_id' => $package->id,
            'reason' => 'Manual assignment request.',
        ])->assertStatus(409);
    }

    public function test_platform_overview_reports_monthly_expected_and_pending_revenue_in_platform_currency(): void
    {
        PlatformSetting::create(['key' => 'billing_currency', 'value' => 'PKR']);
        $tenant = Tenant::create(['name' => 'Cafe Metrics', 'slug' => 'cafe-metrics', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create([
            'name' => 'Monthly Metrics', 'slug' => 'monthly-metrics', 'price' => 3000,
            'currency' => 'PKR', 'billing_period' => 'monthly', 'is_active' => true,
        ]);
        TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'active',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);
        $pendingSubscription = TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'pending',
        ]);
        SubscriptionPayment::create([
            'tenant_id' => $tenant->id, 'tenant_subscription_id' => $pendingSubscription->id,
            'payment_channel' => 'bank_transfer', 'transaction_reference' => 'METRICS-PENDING',
            'amount' => 3000, 'currency' => 'PKR', 'paid_at' => now(),
            'proof_disk' => 'local', 'proof_path' => 'subscription-proofs/metrics/proof.png',
            'status' => 'pending',
        ]);

        $response = $this->get('/platform')->assertOk();
        $metrics = $response->viewData('billingMetrics');
        $this->assertSame(3000.0, (float) $metrics['expected_monthly']);
        $this->assertSame(3000.0, (float) $metrics['pending_amount']);
        $this->assertSame(1, $metrics['pending_count']);
        $this->assertSame('PKR', $metrics['currency']);
    }

    public function test_rejected_payment_requires_a_reason_and_keeps_subscription_unactivated(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Two', 'slug' => 'cafe-two', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 1000, 'currency' => 'PKR']);
        $subscription = TenantSubscription::create(['tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'pending']);
        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id, 'tenant_subscription_id' => $subscription->id,
            'payment_channel' => 'bank_transfer', 'transaction_reference' => 'BANK-999',
            'amount' => 1000, 'currency' => 'PKR', 'paid_at' => now(),
            'proof_disk' => 'local', 'proof_path' => 'subscription-proofs/2/proof.png',
            'status' => 'pending',
        ]);

        $this->post("/platform/billing/payments/{$payment->id}/reject", ['reason' => 'Reference could not be verified.'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('subscription_payments', [
            'id' => $payment->id, 'status' => 'rejected', 'rejection_reason' => 'Reference could not be verified.',
        ]);
        $this->assertDatabaseHas('tenant_subscriptions', ['id' => $subscription->id, 'status' => 'rejected']);
    }

    public function test_feature_entitlements_are_denied_after_subscription_and_grace_period_expire(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Three', 'slug' => 'cafe-three', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 1000, 'currency' => 'PKR']);
        PackageFeature::create(['feature_package_id' => $package->id, 'feature_key' => 'pos', 'label' => 'Point of sale', 'is_enabled' => true]);
        TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'active',
            'starts_at' => now()->subMonth(), 'ends_at' => now()->subDays(10), 'grace_ends_at' => now()->subDay(),
        ]);

        $this->assertFalse(app(SubscriptionEntitlementService::class)->allows($tenant, 'pos'));
        $this->assertDatabaseHas('tenant_subscriptions', ['tenant_id' => $tenant->id, 'status' => 'expired']);
        $this->assertSame('expired', $tenant->fresh()->subscription_status);
    }
    public function test_grace_period_keeps_included_features_available_until_grace_end(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Grace', 'slug' => 'cafe-grace', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Starter', 'slug' => 'starter-grace', 'price' => 1000, 'currency' => 'PKR']);
        PackageFeature::create(['feature_package_id' => $package->id, 'feature_key' => 'pos', 'label' => 'Point of sale', 'is_enabled' => true]);
        TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'active',
            'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay(), 'grace_ends_at' => now()->addDays(3),
        ]);

        $this->assertTrue(app(SubscriptionEntitlementService::class)->allows($tenant, 'pos'));
        $this->assertDatabaseHas('tenant_subscriptions', ['tenant_id' => $tenant->id, 'status' => 'grace_period']);
        $this->assertSame('grace_period', $tenant->fresh()->subscription_status);
    }

    public function test_approved_subscription_uses_its_feature_snapshot_after_package_changes(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Snapshot', 'slug' => 'cafe-snapshot', 'status' => Tenant::STATUS_ACTIVE]);
        $package = FeaturePackage::create(['name' => 'Starter', 'slug' => 'starter-snapshot', 'price' => 1000, 'currency' => 'PKR']);
        PackageFeature::create(['feature_package_id' => $package->id, 'feature_key' => 'pos', 'label' => 'Point of sale', 'is_enabled' => false]);
        TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'active',
            'starts_at' => now(), 'ends_at' => now()->addMonth(),
            'feature_snapshot' => ['pos' => ['enabled' => true, 'limits' => null]],
        ]);

        $this->assertTrue(app(SubscriptionEntitlementService::class)->allows($tenant, 'pos'));
    }

    public function test_approved_renewal_keeps_current_plan_until_its_end_date(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Renewal', 'slug' => 'cafe-renewal', 'status' => Tenant::STATUS_ACTIVE, 'assigned_plan_name' => 'Starter', 'subscription_status' => 'active', 'subscription_ends_at' => now()->addDays(10)]);
        $oldPackage = FeaturePackage::create(['name' => 'Starter', 'slug' => 'starter-renewal', 'price' => 1000, 'currency' => 'PKR']);
        $newPackage = FeaturePackage::create(['name' => 'Growth', 'slug' => 'growth-renewal', 'price' => 2500, 'currency' => 'PKR']);
        PackageFeature::create(['feature_package_id' => $oldPackage->id, 'feature_key' => 'pos', 'label' => 'Point of sale', 'is_enabled' => true]);
        PackageFeature::create(['feature_package_id' => $newPackage->id, 'feature_key' => 'online_orders', 'label' => 'Online orders', 'is_enabled' => true]);
        $old = TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $oldPackage->id, 'status' => 'active',
            'feature_snapshot' => ['pos' => ['enabled' => true, 'limits' => null]],
            'starts_at' => now()->subDays(20), 'ends_at' => now()->addDays(10),
        ]);
        $pending = TenantSubscription::create([
            'tenant_id' => $tenant->id, 'feature_package_id' => $newPackage->id, 'status' => 'pending',
            'feature_snapshot' => ['online_orders' => ['enabled' => true, 'limits' => null]],
            'package_name_snapshot' => 'Growth', 'billing_period_snapshot' => 'monthly',
            'grace_period_days_snapshot' => 0,
        ]);
        $payment = SubscriptionPayment::create([
            'tenant_id' => $tenant->id, 'tenant_subscription_id' => $pending->id,
            'payment_channel' => 'easypaisa', 'transaction_reference' => 'EP-RENEW-1',
            'amount' => 2500, 'currency' => 'PKR', 'paid_at' => now(),
            'proof_disk' => 'local', 'proof_path' => 'subscription-proofs/renewal/proof.png',
            'status' => 'pending',
        ]);

        $this->post("/platform/billing/payments/{$payment->id}/approve")->assertSessionHas('status');
        $this->assertDatabaseHas('tenant_subscriptions', ['id' => $old->id, 'status' => 'active']);
        $this->assertSame('Starter', $tenant->fresh()->assigned_plan_name);
        $this->assertTrue(app(SubscriptionEntitlementService::class)->allows($tenant, 'pos'));
        $this->assertFalse(app(SubscriptionEntitlementService::class)->allows($tenant, 'online_orders'));

        $this->travel(11)->days();
        $this->assertTrue(app(SubscriptionEntitlementService::class)->allows($tenant, 'online_orders'));
        $this->assertSame('Growth', $tenant->fresh()->assigned_plan_name);
    }

    public function test_feature_gated_api_modules_use_server_side_entitlement_middleware(): void
    {
        $expected = [
            'api/admin/setting/branch' => 'tenant.feature:branches',
            'api/admin/setting/analytic-section' => 'tenant.feature:analytics',
            'api/frontend/branch' => 'tenant.feature:branches',
            'api/table/dining-table' => 'tenant.feature:branches',
            'api/table/dining-order' => 'tenant.feature:branches',
            'api/auth/kiosk-login' => 'tenant.feature:kiosk',
            'api/admin/pos' => 'tenant.feature:pos',
            'api/admin/online-order' => 'tenant.feature:online_orders',
            'api/frontend/order' => 'tenant.feature:online_orders',
            'api/admin/delivery-boy' => 'tenant.feature:delivery',
            'api/frontend/delivery-boy-order' => 'tenant.feature:delivery',
            'api/admin/setting/kiosk-machine' => 'tenant.feature:kiosk',
            'api/admin/setting/analytic' => 'tenant.feature:analytics',
            'api/admin/dashboard' => 'tenant.feature:analytics',
            'api/admin/sales-report' => 'tenant.feature:analytics',
            'api/admin/items-report' => 'tenant.feature:analytics',
            'api/admin/credit-balance-report' => 'tenant.feature:analytics',
            'api/admin/table-order' => 'tenant.feature:branches',
            'api/admin/pos-category' => 'tenant.feature:pos',
            'api/admin/ai' => 'tenant.feature:ai_tools',
        ];

        foreach ($expected as $prefix => $middleware) {
            $matching = collect(app('router')->getRoutes())->filter(
                fn ($route) => str_starts_with($route->uri(), $prefix)
            );
            $this->assertNotEmpty($matching, "Expected routes under {$prefix}.");
            foreach ($matching as $route) {
                $this->assertContains($middleware, $route->gatherMiddleware(), "Route [{$route->uri()}] must enforce {$middleware}.");
            }
        }
    }

    public function test_restaurant_navigation_hides_unincluded_features_and_empty_parent_groups(): void
    {
        $menus = [
            ['url' => '#', 'children' => [
                ['url' => 'pos'],
                ['url' => 'online-orders'],
            ]],
            ['url' => '#', 'children' => [
                ['url' => 'dining-tables'],
            ]],
            ['url' => 'items'],
        ];

        $filtered = app(MenuService::class)->filterByEntitlements($menus, [
            'pos' => ['enabled' => false],
            'online_orders' => ['enabled' => true],
            'branches' => ['enabled' => false],
        ]);

        $this->assertCount(2, $filtered);
        $this->assertSame(['online-orders'], array_column($filtered[0]['children'], 'url'));
        $this->assertSame('items', $filtered[1]['url']);
    }

    public function test_restaurant_owner_can_submit_private_payment_proof_at_server_package_price(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe Proof', 'slug' => 'cafe-proof', 'status' => Tenant::STATUS_ACTIVE]);
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $context->set($tenant);
        $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
        $registrar->setPermissionsTeamId($tenant->id);

        try {
            $role = Role::create([$teamKey => $tenant->id, 'name' => 'Owner', 'guard_name' => 'web']);
            $user = User::create([
                'tenant_id' => $tenant->id, 'name' => 'Cafe Owner', 'username' => 'cafe-proof-owner',
                'email' => 'owner@cafe-proof.test', 'password' => bcrypt('OwnerPassword!2026'),
                'branch_id' => 0, 'is_guest' => 0, 'status' => 5,
            ]);
            $user->assignRole($role);

            PlatformSetting::create(['key' => 'manual_billing_enabled', 'value' => true]);
            $package = FeaturePackage::create([
                'name' => 'Growth', 'slug' => 'growth-proof', 'price' => 4500,
                'currency' => 'PKR', 'billing_period' => 'monthly', 'grace_period_days' => 5,
                'is_active' => true,
            ]);
            PackageFeature::create([
                'feature_package_id' => $package->id, 'feature_key' => 'pos',
                'label' => 'Point of sale', 'is_enabled' => true,
            ]);

            Storage::fake('local');
            $request = Request::create('/api/admin/subscription/payment-proof', 'POST', [
                'package_id' => $package->id,
                'payment_channel' => 'easypaisa',
                'transaction_reference' => 'EP-CAFE-PROOF-01',
                'paid_at' => now()->subDay()->toDateTimeString(),
            ], [], ['proof' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')]);
            $request->setUserResolver(fn () => $user);

            $response = app(TenantSubscriptionController::class)->submit($request, $context);

            $this->assertSame(201, $response->getStatusCode());
            $payment = SubscriptionPayment::where('tenant_id', $tenant->id)->firstOrFail();
            $subscription = TenantSubscription::findOrFail($payment->tenant_subscription_id);
            $this->assertSame('4500.00', number_format((float) $payment->amount, 2, '.', ''));
            $this->assertSame('PKR', $payment->currency);
            $this->assertSame('pending', $payment->status);
            $this->assertSame('pending', $subscription->status);
            $this->assertTrue($subscription->feature_snapshot['pos']['enabled']);
            Storage::disk('local')->assertExists($payment->proof_path);
        } finally {
            $registrar->setPermissionsTeamId(null);
            $context->clear();
        }
    }

}
