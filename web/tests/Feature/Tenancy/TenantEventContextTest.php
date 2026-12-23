<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Services\TenantEventContext;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantEventContextTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_background_execution_restores_tenant_and_permission_context_then_clears_it(): void
    {
        $tenant = Tenant::create([
            'name' => 'Queued Restaurant',
            'slug' => 'queued-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $result = app(TenantEventContext::class)->run($tenant->getKey(), function () use ($tenant) {
            $this->assertSame($tenant->getKey(), app(TenantContext::class)->requireCurrent()->getKey());
            $this->assertSame($tenant->getKey(), app(PermissionRegistrar::class)->getPermissionsTeamId());

            return 'processed';
        });

        $this->assertSame('processed', $result);
        $this->assertNull(app(TenantContext::class)->current());
        $this->assertNull(app(PermissionRegistrar::class)->getPermissionsTeamId());
    }

    public function test_background_execution_rejects_a_tenant_mismatch_in_existing_context(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Queue Restaurant A',
            'slug' => 'queue-restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Queue Restaurant B',
            'slug' => 'queue-restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenantA);

        $this->expectException(LogicException::class);

        app(TenantEventContext::class)->run($tenantB->getKey(), fn () => null);
    }

    public function test_background_execution_rejects_inactive_tenants(): void
    {
        $tenant = Tenant::create([
            'name' => 'Suspended Queue Restaurant',
            'slug' => 'suspended-queue-restaurant',
            'status' => Tenant::STATUS_SUSPENDED,
        ]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        app(TenantEventContext::class)->run($tenant->getKey(), fn () => null);
    }
}
