<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\EnsureActivePlatformAdmin;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Auth\AuthenticationException;
use Tests\TestCase;

class PlatformAdminIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Auth::guard('platform_admin')->logout();
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_platform_admin_uses_a_separate_identity_table_and_guard(): void
    {
        $platformAdmin = PlatformAdmin::create([
            'name' => 'Platform Operator',
            'email' => 'operator@cloudbistro.test',
            'password' => Hash::make('PlatformPassword!2026'),
            'is_active' => true,
        ]);

        $tenant = Tenant::create([
            'name' => 'Restaurant Identity Boundary',
            'slug' => 'restaurant-identity-boundary',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenant);
        $restaurantUser = User::create([
            'name' => 'Restaurant Owner',
            'username' => 'restaurant-owner',
            'email' => 'operator@cloudbistro.test',
            'password' => Hash::make('RestaurantPassword!2026'),
            'status' => 5,
        ]);
        app(TenantContext::class)->clear();

        $this->assertTrue(Auth::guard('platform_admin')->attempt([
            'email' => $platformAdmin->email,
            'password' => 'PlatformPassword!2026',
        ]));
        $this->assertInstanceOf(PlatformAdmin::class, Auth::guard('platform_admin')->user());

        Auth::guard('platform_admin')->logout();

        $this->assertFalse(Auth::guard('platform_admin')->attempt([
            'email' => $restaurantUser->email,
            'password' => 'RestaurantPassword!2026',
        ]));
        $this->assertFalse(Schema::hasColumn('platform_admins', 'tenant_id'));
    }

    public function test_inactive_platform_admin_session_is_rejected_and_logged_out(): void
    {
        $platformAdmin = PlatformAdmin::create([
            'name' => 'Disabled Platform Operator',
            'email' => 'disabled@cloudbistro.test',
            'password' => Hash::make('PlatformPassword!2026'),
            'is_active' => false,
        ]);

        Auth::guard('platform_admin')->login($platformAdmin);

        $this->expectException(AuthenticationException::class);

        app(EnsureActivePlatformAdmin::class)->handle(
            Request::create('/platform/control-plane', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']),
            fn () => response('unexpected')
        );
    }
}
