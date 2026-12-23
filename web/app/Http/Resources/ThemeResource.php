<?php

namespace App\Http\Resources;

use App\Models\ThemeSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Resources\Json\JsonResource;

class ThemeResource extends JsonResource
{
    public array $info;

    public function __construct($info)
    {
        parent::__construct($info);
        $this->info = $info;
    }

    public function toArray($request): array
    {
        return [
            'theme_logo' => $this->image('theme_logo', 'logo'),
            'theme_favicon_logo' => $this->image('theme_favicon_logo', 'faviconLogo'),
            'theme_footer_logo' => $this->image('theme_footer_logo', 'footerLogo'),
            'theme_app_logo' => $this->image('theme_app_logo', 'appLogo'),
            'theme_app_name' => $this->info['theme_app_name'] ?? null,
            'theme_tagline' => $this->info['theme_tagline'] ?? null,
            'theme_primary_color' => $this->info['theme_primary_color'] ?? '#FF006B',
            'theme_secondary_color' => $this->info['theme_secondary_color'] ?? '#1F2937',
        ];
    }

    private function image(string $key, string $attribute): string
    {
        $setting = $this->themeImage($key);

        return $setting ? $setting->{$attribute} : route('brand-assets.app-logo');
    }

    public function themeImage(string $key): ?ThemeSetting
    {
        $tenant = app(TenantContext::class)->current();
        if ($tenant === null) {
            return null;
        }

        return ThemeSetting::query()
            ->where('key', $key)
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->first();
    }
}
