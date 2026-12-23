<?php

namespace Tests\Unit\Tenancy;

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
        app(TenantContext::class)->clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_background_work_runs_with_the_tenant_and_clears_context_afterward(): void
    {
        $tenant = $this->activeTenant('event-tenant');

        $result = app(TenantEventContext::class)->run($tenant->getKey(), function () use ($tenant) {
            $this->assertSame($tenant->getKey(), app(TenantContext::class)->requireCurrent()->getKey());
            $this->assertSame($tenant->getKey(), app(PermissionRegistrar::class)->getPermissionsTeamId());

            return 'complete';
        });

        $this->assertSame('complete', $result);
        $this->assertNull(app(TenantContext::class)->current());
        $this->assertNull(app(PermissionRegistrar::class)->getPermissionsTeamId());
    }

    public function test_background_work_clears_tenant_context_when_callback_throws(): void
    {
        $tenant = $this->activeTenant('event-tenant-error');

        try {
            app(TenantEventContext::class)->run($tenant->getKey(), function (): void {
                throw new LogicException('expected test failure');
            });
            $this->fail('The callback exception should be rethrown.');
        } catch (LogicException $exception) {
            $this->assertSame('expected test failure', $exception->getMessage());
        }

        $this->assertNull(app(TenantContext::class)->current());
        $this->assertNull(app(PermissionRegistrar::class)->getPermissionsTeamId());
    }

    public function test_event_cannot_switch_an_already_active_tenant_context(): void
    {
        $tenantA = $this->activeTenant('event-tenant-a');
        $tenantB = $this->activeTenant('event-tenant-b');
        app(TenantContext::class)->set($tenantA);

        try {
            app(TenantEventContext::class)->run($tenantB->getKey(), fn () => null);
            $this->fail('A background event must not switch tenant context.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('does not match', $exception->getMessage());
        }

        $this->assertSame($tenantA->getKey(), app(TenantContext::class)->requireCurrent()->getKey());
    }

    private function activeTenant(string $slug): Tenant
    {
        return Tenant::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'status' => Tenant::STATUS_ACTIVE,
        ]);
    }
}
