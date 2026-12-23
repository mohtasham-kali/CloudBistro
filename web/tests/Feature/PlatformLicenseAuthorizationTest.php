<?php

namespace Tests\Feature;

use App\Http\Requests\LicenseRequest;
use App\Services\LicenseService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Dipokhalder\EnvEditor\EnvEditor;
use Mockery;
use Tests\TestCase;

class PlatformLicenseAuthorizationTest extends TestCase
{
    public function test_license_request_rejects_non_platform_sessions(): void
    {
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('check')->once()->andReturnFalse();
        Auth::shouldReceive('guard')->once()->with('platform_admin')->andReturn($guard);

        $this->assertFalse((new LicenseRequest())->authorize());
    }

    public function test_license_service_rejects_missing_platform_administrator(): void
    {
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->once()->andReturnNull();
        Auth::shouldReceive('guard')->once()->with('platform_admin')->andReturn($guard);

        $service = new LicenseService(Mockery::mock(EnvEditor::class));

        $this->expectException(AuthorizationException::class);
        $service->list();
    }

    public function test_license_service_rejects_non_super_admin_accounts(): void
    {
        $administrator = (object) ['is_active' => true, 'role' => 'restaurant_admin'];
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->once()->andReturn($administrator);
        Auth::shouldReceive('guard')->once()->with('platform_admin')->andReturn($guard);

        $service = new LicenseService(Mockery::mock(EnvEditor::class));

        $this->expectException(AuthorizationException::class);
        $service->list();
    }

    public function test_license_service_rejects_inactive_super_admin_accounts(): void
    {
        $administrator = (object) ['is_active' => false, 'role' => 'super_admin'];
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->once()->andReturn($administrator);
        Auth::shouldReceive('guard')->once()->with('platform_admin')->andReturn($guard);

        $service = new LicenseService(Mockery::mock(EnvEditor::class));

        $this->expectException(AuthorizationException::class);
        $service->list();
    }

    public function test_global_license_route_is_platform_only_and_not_available_to_tenant_api(): void
    {
        $platformRoute = Route::getRoutes()->getByName('platform.license.index');

        $this->assertNotNull($platformRoute);
        $this->assertContains('platform.host', $platformRoute->gatherMiddleware());
        $this->assertContains('platform.admin', $platformRoute->gatherMiddleware());

        $tenantLicenseRoutes = collect(Route::getRoutes())->filter(
            fn ($route) => $route->uri() === 'api/admin/setting/license'
        );

        $this->assertCount(0, $tenantLicenseRoutes);
    }
}
