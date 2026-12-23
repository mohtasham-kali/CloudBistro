<?php

namespace App\Services;

use App\Models\ThemeSetting;
use App\Support\Tenancy\TenantContext;

class TenantBranding
{
    public function __construct(
        private TenantContext $tenantContext,
        private TenantSettings $tenantSettings
    ) {
    }

    public function current(): array
    {
        // Order notifications must never fall back to another tenant or platform identity.
        $tenant = $this->tenantContext->requireCurrent();

        $theme = $this->tenantSettings->group('theme')->all();
        $company = $this->tenantSettings->group('company')->all();
        $logo = ThemeSetting::query()
            ->where('key', 'theme_logo')
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->first();

        return [
            'name' => ($theme['theme_app_name'] ?? null) ?: ($company['company_name'] ?? $tenant->name),
            'tagline' => $theme['theme_tagline'] ?? null,
            'logo' => $logo?->logo ?? route('brand-assets.app-logo'),
            'primary_color' => $theme['theme_primary_color'] ?? '#FF006B',
            'secondary_color' => $theme['theme_secondary_color'] ?? '#1F2937',
        ];
    }
}
