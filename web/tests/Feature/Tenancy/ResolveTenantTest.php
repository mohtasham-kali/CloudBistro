<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\ResolveTenant;
use App\Models\Tenant;
use App\Models\FeaturePackage;
use App\Models\PackageFeature;
use App\Models\TenantSubscription;
use App\Models\Item;
use App\Models\Order;
use App\Models\TenantAppInstallation;
use App\Models\TenantDomain;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Enums\Status;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ResolveTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }




    public function test_payment_return_url_resolves_tenant_from_the_persisted_order_owner(): void
    {
        $tenant = Tenant::create([
            'name' => 'Payment Restaurant',
            'slug' => 'payment-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $userId = DB::table('users')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Payment Customer',
            'username' => 'payment-customer',
            'email' => 'payment@example.test',
            'password' => bcrypt('password'),
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $branchId = DB::table('branches')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Main Branch',
            'city' => 'Karachi',
            'state' => 'Sindh',
            'zip_code' => '74000',
            'address' => 'Main Road',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'user_id' => $userId,
            'branch_id' => $branchId,
            'subtotal' => '10.000000',
            'total' => '10.000000',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $route = Route::get('/payment-tenant-test/{order}', fn () => null)
            ->name('payment.test-success');
        $request = Request::create('http://localhost/payment-tenant-test/' . $orderId, 'GET');
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $response = app(ResolveTenant::class)->handle($request, function () use ($orderId) {
            return response()->json([
                'order_id' => $orderId,
                'tenant_id' => app(TenantContext::class)->id(),
            ]);
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'order_id' => $orderId,
            'tenant_id' => $tenant->getKey(),
        ], $response->getData(true));
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_untrusted_host_cannot_select_tenant_with_a_bearer_token(): void
    {
        $tenant = Tenant::create([
            'name' => 'Protected Restaurant',
            'slug' => 'protected-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenant);
        $user = User::create([
            'name' => 'Restaurant Admin',
            'username' => 'protected-admin',
            'email' => 'admin@protected.example.test',
            'password' => 'password',
            'status' => 5,
        ]);
        $plainTextToken = $user->createToken('dashboard')->plainTextToken;
        app(TenantContext::class)->clear();

        $request = Request::create('https://untrusted.example.test/api/admin/dashboard', 'GET');
        $request->headers->set('Authorization', 'Bearer ' . $plainTextToken);

        $this->expectException(NotFoundHttpException::class);
        app(ResolveTenant::class)->handle($request, fn () => response('unexpected'));
    }

    public function test_central_dashboard_resolves_tenant_from_a_valid_sanctum_bearer_token(): void
    {
        $tenant = Tenant::create([
            'name' => 'Dashboard Restaurant',
            'slug' => 'dashboard-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenant);
        $user = User::create([
            'name' => 'Restaurant Admin',
            'username' => 'restaurant-admin',
            'email' => 'admin@dashboard.example.test',
            'password' => 'password',
            'status' => 5,
        ]);
        $plainTextToken = $user->createToken('dashboard')->plainTextToken;
        app(TenantContext::class)->clear();

        $request = Request::create('/api/admin/dashboard', 'GET');
        $request->headers->set('Authorization', 'Bearer ' . $plainTextToken);
        $response = app(ResolveTenant::class)->handle($request, function () use ($request) {
            return response()->json([
                'tenant_id' => app(TenantContext::class)->id(),
                'request_tenant_id' => $request->attributes->get('tenant')?->getKey(),
            ]);
        });

        $this->assertSame($tenant->getKey(), $response->getData()->tenant_id);
        $this->assertSame($tenant->getKey(), $response->getData()->request_tenant_id);
        $this->assertNull(app(TenantContext::class)->current());
    }


    public function test_tenant_context_is_resolved_before_implicit_model_binding(): void
    {
        $tenant = Tenant::create([
            'name' => 'Binding Restaurant',
            'slug' => 'binding-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $installation = TenantAppInstallation::create([
            'tenant_id' => $tenant->getKey(),
            'app_type' => TenantAppInstallation::TYPE_CUSTOMER,
            'platform' => TenantAppInstallation::PLATFORM_ANDROID,
            'bundle_identifier' => 'com.example.binding',
            'status' => TenantAppInstallation::STATUS_ACTIVE,
        ]);

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Meals',
            'slug' => 'binding-meals',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $itemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'item_category_id' => $categoryId,
            'name' => 'Bound Burger',
            'slug' => 'bound-burger',
            'price' => '9.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $route = Route::get('/_tenant-item-binding/{item}', function (Item $item) {
            return response()->json(['item_id' => $item->getKey(), 'tenant_id' => $item->tenant_id]);
        });
        $request = Request::create('http://localhost/_tenant-item-binding/' . $itemId, 'GET');
        $request->headers->set('X-Tenant-Installation', $installation->public_id);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $response = app(ResolveTenant::class)->handle($request, function () use ($request) {
            return app(SubstituteBindings::class)->handle($request, fn () => response()->json([
                'item_id' => $request->route('item')->getKey(),
                'tenant_id' => $request->route('item')->tenant_id,
            ]));
        });

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'item_id' => $itemId,
            'tenant_id' => $tenant->getKey(),
        ], $response->getData(true));
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_tenant_installation_cannot_bind_another_tenants_guessed_item_id(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Item Owner A',
            'slug' => 'item-owner-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Item Owner B',
            'slug' => 'item-owner-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $installationA = TenantAppInstallation::create([
            'tenant_id' => $tenantA->getKey(),
            'app_type' => TenantAppInstallation::TYPE_CUSTOMER,
            'platform' => TenantAppInstallation::PLATFORM_ANDROID,
            'bundle_identifier' => 'com.example.item-owner-a',
            'status' => TenantAppInstallation::STATUS_ACTIVE,
        ]);

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'name' => 'Foreign Meals',
            'slug' => 'foreign-meals',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $foreignItemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'item_category_id' => $categoryId,
            'name' => 'Foreign Burger',
            'slug' => 'foreign-burger',
            'price' => '12.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $route = Route::get('/_tenant-cross-item-test/{item}', function (Item $item) {
            return response()->json(['item_id' => $item->getKey()]);
        });
        $request = Request::create('http://localhost/_tenant-cross-item-test/' . $foreignItemId, 'GET');
        $request->headers->set('X-Tenant-Installation', $installationA->public_id);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        try {
            app(ResolveTenant::class)->handle($request, function () use ($request) {
                return app(SubstituteBindings::class)->handle($request, fn () => response()->json([
                    'item_id' => $request->route('item')->getKey(),
                ]));
            });
            $this->fail('A tenant must not bind another tenant\'s item.');
        } catch (ModelNotFoundException|NotFoundHttpException $exception) {
            $this->assertNull(app(TenantContext::class)->current());
        }
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_active_registered_installation_resolves_and_clears_tenant_context(): void
    {
        $tenant = Tenant::create([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $installation = TenantAppInstallation::create([
            'tenant_id' => $tenant->getKey(),
            'app_type' => TenantAppInstallation::TYPE_CUSTOMER,
            'platform' => TenantAppInstallation::PLATFORM_ANDROID,
            'bundle_identifier' => 'com.example.restaurant',
            'status' => TenantAppInstallation::STATUS_ACTIVE,
        ]);

        $request = Request::create('/_tenant-resolution-test', 'GET');
        $request->headers->set('X-Tenant-Installation', $installation->public_id);
        $response = app(ResolveTenant::class)->handle($request, function () {
            return response()->json(['tenant_id' => app(TenantContext::class)->id()]);
        });

        $this->assertSame($tenant->getKey(), $response->getData()->tenant_id);
        $this->assertNull(app(TenantContext::class)->current());
        $this->assertNull(app(PermissionRegistrar::class)->getPermissionsTeamId());
    }

    public function test_unknown_installation_fails_closed(): void
    {
        $request = Request::create('/_tenant-resolution-test', 'GET');
        $request->headers->set('X-Tenant-Installation', '00000000-0000-4000-8000-000000000000');

        try {
            app(ResolveTenant::class)->handle($request, fn () => response('unexpected'));
            $this->fail('Unknown installation should be rejected.');
        } catch (NotFoundHttpException) {
            $this->assertNull(app(TenantContext::class)->current());
        }
    }

    public function test_verified_domain_resolves_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Restaurant B',
            'slug' => 'restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $package = FeaturePackage::create(['name' => 'Domain Plan', 'slug' => 'domain-plan', 'price' => 1000, 'currency' => 'PKR']);
        PackageFeature::create(['feature_package_id' => $package->id, 'feature_key' => 'custom_domain', 'label' => 'Custom domain', 'is_enabled' => true]);
        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'feature_package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addMonth(),
            'feature_snapshot' => ['custom_domain' => ['enabled' => true, 'limits' => null]],
        ]);

        TenantDomain::create([
            'tenant_id' => $tenant->getKey(),
            'domain' => 'restaurant-b.example.test',
            'status' => TenantDomain::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        $request = Request::create('http://restaurant-b.example.test/_tenant-resolution-test', 'GET');
        $response = app(ResolveTenant::class)->handle($request, function () {
            return response()->json(['tenant_id' => app(TenantContext::class)->id()]);
        });

        $this->assertSame($tenant->getKey(), $response->getData()->tenant_id);
        $this->assertNull(app(TenantContext::class)->current());
    }

    public function test_domain_and_installation_for_different_tenants_are_rejected(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Restaurant B',
            'slug' => 'restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        TenantDomain::create([
            'tenant_id' => $tenantA->getKey(),
            'domain' => 'restaurant-a.example.test',
            'status' => TenantDomain::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        $installation = TenantAppInstallation::create([
            'tenant_id' => $tenantB->getKey(),
            'app_type' => TenantAppInstallation::TYPE_CUSTOMER,
            'platform' => TenantAppInstallation::PLATFORM_ANDROID,
            'bundle_identifier' => 'com.example.restaurant-b',
            'status' => TenantAppInstallation::STATUS_ACTIVE,
        ]);

        $request = Request::create('http://restaurant-a.example.test/_tenant-resolution-test', 'GET');
        $request->headers->set('X-Tenant-Installation', $installation->public_id);

        try {
            app(ResolveTenant::class)->handle($request, fn () => response('unexpected'));
            $this->fail('Mismatched tenant identities should be rejected.');
        } catch (NotFoundHttpException) {
            $this->assertNull(app(TenantContext::class)->current());
        }
    }
}
