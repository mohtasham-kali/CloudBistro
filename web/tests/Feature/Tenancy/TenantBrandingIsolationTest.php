<?php

namespace Tests\Feature\Tenancy;

use App\Http\Resources\SettingResource;
use App\Http\Resources\ThemeResource;
use App\Models\Tenant;
use App\Models\ThemeSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantBrandingIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_theme_and_config_resources_only_resolve_the_active_tenants_brand_settings(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Brand Restaurant A',
            'slug' => 'brand-restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Brand Restaurant B',
            'slug' => 'brand-restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $settingA = $this->createThemeSetting($tenantA, 'theme_logo');
        $settingB = $this->createThemeSetting($tenantB, 'theme_logo');

        app(TenantContext::class)->set($tenantA);
        $themeResource = new ThemeResource([
            'theme_primary_color' => '#123456',
            'theme_secondary_color' => '#654321',
            'theme_app_name' => 'Restaurant A App',
        ]);
        $this->assertSame($settingA, $themeResource->themeImage('theme_logo')->getKey());

        $configResource = new SettingResource([
            'company_name' => 'Restaurant A',
            'theme_primary_color' => '#123456',
            'theme_secondary_color' => '#654321',
        ]);
        $this->assertSame($settingA, $configResource->themeImage('theme_logo')->getKey());

        app(TenantContext::class)->clear();
        app(TenantContext::class)->set($tenantB);
        $this->assertSame($settingB, $themeResource->themeImage('theme_logo')->getKey());
        $this->assertSame($settingB, $configResource->themeImage('theme_logo')->getKey());

        app(TenantContext::class)->clear();
        $this->assertNull($themeResource->themeImage('theme_logo'));
        $this->assertNull($configResource->themeImage('theme_logo'));
    }

    public function test_cloud_bistro_and_app_source_logos_are_served_as_fixed_public_assets(): void
    {
        $this->get(route('brand-assets.platform-logo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('brand-assets.app-logo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_order_email_branding_fails_closed_without_tenant_context(): void
    {
        $this->expectException(\LogicException::class);
        app(\App\Services\TenantBranding::class)->current();
    }

    public function test_theme_resource_exposes_tenant_app_identity_with_safe_defaults(): void
    {
        $tenant = Tenant::create([
            'name' => 'Brand Defaults',
            'slug' => 'brand-defaults',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenant);
        $data = (new ThemeResource([]))->resolve();

        $this->assertSame('#FF006B', $data['theme_primary_color']);
        $this->assertSame('#1F2937', $data['theme_secondary_color']);
        $this->assertNull($data['theme_app_name']);
        $this->assertNull($data['theme_tagline']);
        $this->assertSame(route('brand-assets.app-logo'), $data['theme_app_logo']);
    }

    private function createThemeSetting(Tenant $tenant, string $key): int
    {
        return DB::table('settings')->insertGetId([
            'group' => 'theme',
            'key' => $key,
            'payload' => json_encode(['value' => null]),
            'settingable_type' => $tenant->getMorphClass(),
            'settingable_id' => $tenant->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
