<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\TenantMedia;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_media_is_assigned_to_the_active_tenant_and_scoped_on_reads(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Media Restaurant A',
            'slug' => 'media-restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Media Restaurant B',
            'slug' => 'media-restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenantA);

        $media = TenantMedia::create([
            'model_type' => Tenant::class,
            'model_id' => $tenantA->getKey(),
            'collection_name' => 'tenant-branding',
            'name' => 'logo',
            'file_name' => 'logo.png',
            'disk' => 'public',
            'size' => 128,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $this->assertSame($tenantA->getKey(), (int) $media->tenant_id);
        $this->assertTrue(TenantMedia::query()->whereKey($media->getKey())->exists());

        app(TenantContext::class)->clear();
        app(TenantContext::class)->set($tenantB);
        $this->assertFalse(TenantMedia::query()->whereKey($media->getKey())->exists());

        app(TenantContext::class)->clear();
        $this->assertFalse(TenantMedia::query()->whereKey($media->getKey())->exists());
    }

    public function test_media_cannot_be_attached_to_another_tenants_owner(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Media Owner A',
            'slug' => 'media-owner-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Media Uploader B',
            'slug' => 'media-uploader-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenantB);

        $this->expectException(LogicException::class);

        TenantMedia::create([
            'model_type' => Tenant::class,
            'model_id' => $tenantA->getKey(),
            'collection_name' => 'tenant-branding',
            'name' => 'logo',
            'file_name' => 'logo.png',
            'disk' => 'public',
            'size' => 128,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);
    }
}
