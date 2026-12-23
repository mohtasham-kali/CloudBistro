<?php

namespace Tests\Unit\Tenancy;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use LogicException;
use PHPUnit\Framework\TestCase;

class TenantContextTest extends TestCase
{
    public function test_context_requires_explicit_tenant_and_can_be_cleared(): void
    {
        $context = new TenantContext();

        $this->assertNull($context->current());
        $this->assertNull($context->id());
        $this->expectException(LogicException::class);
        $context->requireCurrent();
    }

    public function test_context_exposes_only_the_explicitly_set_tenant(): void
    {
        $context = new TenantContext();
        $tenant = new Tenant(['name' => 'Restaurant A', 'slug' => 'restaurant-a', 'status' => Tenant::STATUS_ACTIVE]);
        $tenant->id = 42;

        $context->set($tenant);

        $this->assertSame($tenant, $context->current());
        $this->assertSame(42, $context->id());

        $context->clear();
        $this->assertNull($context->current());
    }
}
