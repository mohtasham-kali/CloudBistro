<?php

namespace Tests\Unit\Models;

use App\Models\Tenant;
use PHPUnit\Framework\TestCase;

class TenantTest extends TestCase
{
    public function test_only_active_non_deleted_tenants_are_active(): void
    {
        $tenant = new Tenant(['name' => 'Example', 'slug' => 'example', 'status' => Tenant::STATUS_ACTIVE]);

        $this->assertTrue($tenant->isActive());

        $tenant->status = Tenant::STATUS_SUSPENDED;
        $this->assertFalse($tenant->isActive());
    }
}
