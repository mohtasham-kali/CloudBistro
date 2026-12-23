<?php

namespace Tests\Feature\Tenancy;

use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlatformTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_platform_login_is_a_separate_super_admin_session(): void
    {
        $admin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'superadmin@example.test',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);

        $this->get('/login/admin')->assertOk();
        $this->get('/platform/login')->assertRedirect('/login/admin');
        $this->post('/login/admin', [
            'email' => 'superadmin@example.test',
            'password' => 'VeryStrongPlatformPassword!2026',
        ])->assertRedirect(route('platform.overview'));

        $this->assertAuthenticatedAs($admin, 'platform_admin');
    }

    public function test_restaurant_login_page_renders_without_requesting_a_restaurant_code(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Email / Password')
            ->assertSee('PIN Login')
            ->assertDontSee('Restaurant code');
    }

    public function test_platform_license_page_renders_for_a_super_admin_without_loading_license_secrets(): void
    {
        $admin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'license-admin@example.test',
            'role' => 'super_admin',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'platform_admin')
            ->get('/platform/license')
            ->assertOk()
            ->assertSee('Platform license')
            ->assertSee('license_key');
    }

    public function test_platform_operator_can_create_update_suspend_reactivate_and_archive_a_restaurant(): void
    {
        $admin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'operator@example.test',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);

        $admin->refresh();
        $this->actingAs($admin, 'platform_admin');

        $this->post('/platform/restaurants', [
            'name' => 'Harbour Cafe',
            'slug' => 'harbour-cafe',
            'timezone' => 'Asia/Karachi',
            'locale' => 'en',
            'owner_name' => 'Cafe Owner',
            'owner_email' => 'owner@harbour.test',
            'owner_password' => 'RestaurantOwnerPassword!2026',
            'owner_password_confirmation' => 'RestaurantOwnerPassword!2026',
            'owner_pin' => '482619',
        ])->assertRedirect(route('platform.tenants.index'));

        $tenant = Tenant::where('slug', 'harbour-cafe')->firstOrFail();
        $this->assertSame(Tenant::STATUS_PROVISIONING, $tenant->status);
        $this->assertDatabaseHas('settings', [
            'group' => 'theme',
            'key' => 'theme_app_name',
            'settingable_type' => Tenant::class,
            'settingable_id' => $tenant->id,
        ]);
        $this->assertDatabaseHas('settings', [
            'group' => 'theme',
            'key' => 'theme_secondary_color',
            'settingable_type' => Tenant::class,
            'settingable_id' => $tenant->id,
        ]);
        $owner = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('email', 'owner@harbour.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('RestaurantOwnerPassword!2026', $owner->password));
        $this->assertNotEmpty($owner->login_pin_hash);
        $this->assertNotEmpty($owner->login_pin_lookup);
        $this->assertDatabaseMissing('tenant_invitations', [
            'tenant_id' => $tenant->id,
            'email' => 'owner@harbour.test',
        ]);
        Mail::assertNothingSent();

        $this->put("/platform/restaurants/{$tenant->id}", [
            'name' => 'Harbour Cafe Updated',
            'slug' => 'harbour-cafe',
            'timezone' => 'Asia/Karachi',
            'locale' => 'en',
            'app_release_channel' => 'stable',
            'subscription_status' => 'active',
            'assigned_plan_name' => 'Starter',
        ])->assertSessionHas('status');

        $this->post("/platform/restaurants/{$tenant->id}/activate")->assertSessionHas('status');
        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->fresh()->status);

        $this->post("/platform/restaurants/{$tenant->id}/suspend")->assertSessionHas('status');
        $this->assertSame(Tenant::STATUS_SUSPENDED, $tenant->fresh()->status);

        $this->post("/platform/restaurants/{$tenant->id}/activate")->assertSessionHas('status');
        $this->delete("/platform/restaurants/{$tenant->id}")->assertSessionHas('status');

        $this->assertSoftDeleted('tenants', ['id' => $tenant->id]);
        $this->assertSame(Tenant::STATUS_ARCHIVED, Tenant::withTrashed()->findOrFail($tenant->id)->status);
    }

    public function test_package_catalog_seeds_default_plans_and_uses_create_edit_modals(): void
    {
        $admin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'packages-admin@example.test',
            'role' => 'super_admin',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'platform_admin')
            ->get('/platform/billing/packages')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('Growth')
            ->assertSee('Enterprise')
            ->assertSee('create-package-modal')
            ->assertSee('edit-package-');

        $this->assertDatabaseHas('feature_packages', ['slug' => 'starter', 'currency' => 'PKR']);
        $this->assertDatabaseHas('feature_packages', ['slug' => 'growth', 'currency' => 'PKR']);
        $this->assertDatabaseHas('feature_packages', ['slug' => 'enterprise', 'currency' => 'PKR']);
    }

    public function test_restaurant_user_cannot_access_platform_management_routes(): void
    {
        $tenant = Tenant::create([
            'name' => 'Restaurant One',
            'slug' => 'restaurant-one',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        app(\App\Support\Tenancy\TenantContext::class)->set($tenant);
        $restaurantUser = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Restaurant Admin',
            'email' => 'restaurant-admin@example.test',
            'username' => 'restaurant-admin',
            'password' => 'RestaurantPassword!2026',
            'branch_id' => 0,
            'is_guest' => 0,
            'status' => 5,
        ]);
        app(\App\Support\Tenancy\TenantContext::class)->clear();

        $this->actingAs($restaurantUser, 'web');
        $this->get('/platform/restaurants')->assertRedirect(route('platform.login'));
        $this->get('/platform/settings')->assertRedirect(route('platform.login'));
        $this->get('/platform/audit')->assertRedirect(route('platform.login'));
    }
    public function test_platform_settings_and_audit_are_restricted_and_audited(): void
    {
        $this->get('/platform/settings')->assertRedirect(route('platform.login'));
        $this->get('/platform/audit')->assertRedirect(route('platform.login'));

        $admin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'settings@example.test',
            'password' => 'VeryStrongPlatformPassword!2026',
            'is_active' => true,
        ]);

        $admin->refresh();
        $this->actingAs($admin, 'platform_admin');
        $this->get('/platform')->assertOk();
        $this->get('/platform/settings')->assertOk();
        $this->put('/platform/settings', [
            'platform_name' => 'Cloud Bistro',
            'support_email' => 'support@example.test',
            'default_timezone' => 'Asia/Karachi',
            'maintenance_mode' => false,
            'allow_new_tenants' => true,
            'default_app_release_channel' => 'stable',
            'billing_currency' => 'PKR',
            'manual_billing_enabled' => true,
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'billing_currency',
            'value' => 'PKR',
        ]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'platform_admin_id' => $admin->id,
            'action' => 'platform.billing.settings.updated',
        ]);
        $this->get('/platform/audit')->assertOk();
    }

    public function test_platform_control_plane_routes_require_the_platform_guard(): void
    {
        foreach (['/platform', '/platform/settings', '/platform/audit', '/platform/restaurants'] as $path) {
            $this->get($path)->assertRedirect(route('platform.login'));
        }
    }

    public function test_every_platform_management_route_uses_platform_admin_middleware(): void
    {
        $publicTokenRoutes = [
            'platform.login',
            'platform.login.store',
            'platform.login.admin',
            'platform.login.admin.store',
            'platform.invitations.accept',
            'platform.invitations.accept.store',
            'platform.invitation.accepted',
            'platform.invitations.recover',
            'platform.invitations.recover.store',
            'platform.builds.artifact-upload.api',
            'platform.builds.github-payload.api',
            'platform.builds.runner-callback.api',
        ];

        foreach (app('router')->getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || !str_starts_with($name, 'platform.')) {
                continue;
            }

            if (in_array($name, $publicTokenRoutes, true)) {
                continue;
            }

            $this->assertContains('platform.admin', $route->gatherMiddleware(), "Platform route [{$name}] is missing platform.admin middleware.");
        }

        foreach (app('router')->getRoutes() as $route) {
            $this->assertFalse(
                $route->getName() && str_starts_with($route->getName(), 'platform.api.'),
                'Super Admin control-plane routes must not be exposed through the restaurant API.'
            );
        }
    }

}
