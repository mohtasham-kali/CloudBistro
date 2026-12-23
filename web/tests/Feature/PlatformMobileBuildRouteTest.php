<?php

namespace Tests\Feature;

use App\Models\TenantMobileBuild;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlatformMobileBuildRouteTest extends TestCase
{
    public function test_build_manager_routes_are_restricted_to_platform_admin_sessions(): void
    {
        foreach (['platform.builds.index', 'platform.builds.store', 'platform.builds.download', 'platform.builds.publish', 'platform.builds.signing.store', 'platform.builds.signing.revoke', 'platform.builds.version-policy.update', 'platform.builds.firebase.store', 'platform.builds.firebase.remove'] as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing route {$name}");
            $this->assertContains('platform.host', $route->gatherMiddleware());
            $this->assertContains('platform.admin', $route->gatherMiddleware());
        }
    }

    public function test_runner_artifact_upload_is_an_hmac_authenticated_api_route(): void
    {
        $route = Route::getRoutes()->getByName('platform.builds.artifact-upload.api');

        $this->assertNotNull($route);
        $this->assertStringStartsWith('api/', $route->uri());
        $this->assertNotContains('platform.admin', $route->gatherMiddleware());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }

    public function test_tenant_detail_and_mobile_storage_settings_routes_are_platform_admin_only(): void
    {
        foreach (['platform.tenants.show', 'platform.settings.mobile-storage.update'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Missing route {$name}");
            $this->assertContains('platform.host', $route->gatherMiddleware());
            $this->assertContains('platform.admin', $route->gatherMiddleware());
        }
    }

    public function test_github_actions_payload_endpoint_is_an_api_route(): void
    {
        $route = Route::getRoutes()->getByName('platform.builds.github-payload.api');

        $this->assertNotNull($route);
        $this->assertStringStartsWith('api/', $route->uri());
        $this->assertNotContains('platform.admin', $route->gatherMiddleware());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }

    public function test_runner_callback_is_an_api_route_and_not_a_browser_session_route(): void
    {
        $route = Route::getRoutes()->getByName('platform.builds.runner-callback.api');

        $this->assertNotNull($route);
        $this->assertStringStartsWith('api/', $route->uri());
        $this->assertNotContains('platform.admin', $route->gatherMiddleware());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }

    public function test_tenant_version_policy_endpoint_is_registered(): void
    {
        $routes = collect(Route::getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'app-version/{appType}/{platform}'));
        $this->assertNotEmpty($routes);
        foreach ($routes as $route) {
            $this->assertContains('tenant.resolve', $route->gatherMiddleware());
        }
    }

    public function test_build_requires_success_status_and_complete_artifact_metadata_before_download(): void
    {
        $build = new TenantMobileBuild([
            'status' => TenantMobileBuild::STATUS_RUNNING,
            'artifact_path' => 'build-artifacts/1/example/app.aab',
            'artifact_sha256' => str_repeat('a', 64),
            'artifact_size' => 100,
        ]);

        $this->assertFalse($build->hasVerifiedArtifact());

        $build->status = TenantMobileBuild::STATUS_SUCCEEDED;
        $this->assertTrue($build->hasVerifiedArtifact());

        $build->artifact_sha256 = null;
        $this->assertFalse($build->hasVerifiedArtifact());
    }
}
