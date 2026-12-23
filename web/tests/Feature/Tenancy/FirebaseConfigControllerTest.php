<?php

namespace Tests\Feature\Tenancy;

use App\Http\Controllers\Frontend\FirebaseConfigController;
use App\Models\Tenant;
use App\Services\TenantSettings;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FirebaseConfigControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_public_firebase_web_config_is_resolved_from_the_active_tenant_only(): void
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

        app(TenantContext::class)->set($tenantA);
        app(TenantSettings::class)->group('notification')->set([
            'notification_fcm_api_key' => 'tenant-a-public-key',
            'notification_fcm_project_id' => 'tenant-a-project',
            'notification_fcm_json_file' => 'https://private.example.test/service-account.json',
        ]);

        app(TenantContext::class)->clear();
        app(TenantContext::class)->set($tenantB);
        app(TenantSettings::class)->group('notification')->set([
            'notification_fcm_api_key' => 'tenant-b-public-key',
            'notification_fcm_project_id' => 'tenant-b-project',
            'notification_fcm_json_file' => 'https://private.example.test/other-service-account.json',
        ]);

        $response = app(FirebaseConfigController::class)->show();
        $data = $response->getData(true);

        $this->assertSame('tenant-b-public-key', $data['apiKey']);
        $this->assertSame('tenant-b-project', $data['projectId']);
        $this->assertArrayNotHasKey('notification_fcm_json_file', $data);
        $this->assertArrayNotHasKey('notification_fcm_secret_key', $data);
    }
}
