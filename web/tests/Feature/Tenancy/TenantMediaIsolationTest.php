<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\TenantMedia;
use App\Support\Media\TenantPathGenerator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantMediaIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_media_queries_are_scoped_to_the_active_tenant(): void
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

        $mediaA = $this->insertMedia($tenantA->getKey());
        $this->insertMedia($tenantB->getKey());

        app(TenantContext::class)->set($tenantA);

        $this->assertSame([$mediaA], TenantMedia::query()->pluck('id')->all());
    }

    public function test_media_cannot_be_attached_to_another_tenants_model(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Media Owner A',
            'slug' => 'media-owner-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Media Owner B',
            'slug' => 'media-owner-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'name' => 'Foreign Category',
            'slug' => 'foreign-category',
            'status' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $itemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'item_category_id' => $categoryId,
            'name' => 'Foreign Item',
            'slug' => 'foreign-item',
            'price' => '10.000000',
            'status' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantContext::class)->set($tenantA);

        $this->expectException(\LogicException::class);
        TenantMedia::create([
            'model_type' => \App\Models\Item::class,
            'model_id' => $itemId,
            'collection_name' => 'item',
            'name' => 'foreign-image',
            'file_name' => 'foreign-image.jpg',
            'disk' => 'public',
            'size' => 10,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);
    }

    public function test_media_can_be_attached_to_tenant_owned_notification_settings(): void
    {
        $tenant = Tenant::create([
            'name' => 'Notification Media Restaurant',
            'slug' => 'notification-media-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $settingId = DB::table('settings')->insertGetId([
            'group' => 'notification',
            'key' => 'notification_fcm_json_file',
            'payload' => json_encode(['value' => null]),
            'settingable_type' => Tenant::class,
            'settingable_id' => $tenant->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantContext::class)->set($tenant);

        $media = TenantMedia::create([
            'model_type' => \App\Models\NotificationSetting::class,
            'model_id' => $settingId,
            'collection_name' => 'notification-file',
            'name' => 'service-account',
            'file_name' => 'service-account.json',
            'disk' => 'local',
            'size' => 10,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $this->assertSame($tenant->getKey(), $media->tenant_id);
    }

    public function test_media_is_invisible_without_a_tenant_context(): void
    {
        $tenant = Tenant::create([
            'name' => 'No Context Restaurant',
            'slug' => 'no-context-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $this->insertMedia($tenant->getKey());

        $this->assertSame(0, TenantMedia::query()->count());
    }

    public function test_new_tenant_media_uses_a_separate_storage_prefix_and_tenant_one_keeps_legacy_path(): void
    {
        $generator = new TenantPathGenerator();

        $legacyMedia = new TenantMedia();
        $legacyMedia->setAttribute('id', 91);
        $legacyMedia->setAttribute('tenant_id', 1);

        $tenantMedia = new TenantMedia();
        $tenantMedia->setAttribute('id', 92);
        $tenantMedia->setAttribute('tenant_id', 7);

        $this->assertSame('91/', $generator->getPath($legacyMedia));
        $this->assertSame('tenants/7/media/92/', $generator->getPath($tenantMedia));
        $this->assertSame('tenants/7/media/92/conversions/', $generator->getPathForConversions($tenantMedia));
        $this->assertSame('tenants/7/media/92/responsive-images/', $generator->getPathForResponsiveImages($tenantMedia));
    }

    private function insertMedia(int $tenantId): int
    {
        return DB::table('media')->insertGetId([
            'tenant_id' => $tenantId,
            'model_type' => 'App\\Models\\Item',
            'model_id' => 1,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'collection_name' => 'item',
            'name' => 'test-image',
            'file_name' => 'test-image.jpg',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 10,
            'manipulations' => json_encode([]),
            'custom_properties' => json_encode([]),
            'generated_conversions' => json_encode([]),
            'responsive_images' => json_encode([]),
            'order_column' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
