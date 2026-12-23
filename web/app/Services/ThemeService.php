<?php

namespace App\Services;

use Exception;
use App\Models\Tenant;
use App\Models\ThemeSetting;
use App\Http\Requests\ThemeRequest;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;
use App\Support\Tenancy\TenantContext;

class ThemeService
{
    public function __construct(
        private TenantSettings $tenantSettings,
        private TenantContext $tenantContext
    ) {
    }

    public function list()
    {
        try {
            return $this->tenantSettings->group('theme')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(ThemeRequest $request)
    {
        try {
            $values = $request->safe()->except([
                'theme_logo',
                'theme_favicon_logo',
                'theme_footer_logo',
                'theme_app_logo',
            ]);
            foreach (['theme_logo', 'theme_favicon_logo', 'theme_footer_logo', 'theme_app_logo'] as $fileKey) {
                if ($request->hasFile($fileKey)) {
                    // Ensure the tenant-owned settings row exists before attaching media.
                    $values[$fileKey] = null;
                }
            }
            $this->tenantSettings->group('theme')->set($values);

            $tenant = $this->tenantContext->requireCurrent();
            $this->updateTenantMedia($tenant, 'theme_logo', $request, 'theme-logo');
            $this->updateTenantMedia($tenant, 'theme_favicon_logo', $request, 'theme-favicon-logo');
            $this->updateTenantMedia($tenant, 'theme_footer_logo', $request, 'theme-footer-logo');
            $this->updateTenantMedia($tenant, 'theme_app_logo', $request, 'theme-app-logo');

            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function updateTenantMedia(Tenant $tenant, string $key, ThemeRequest $request, string $collection): void
    {
        if (!$request->hasFile($key)) {
            return;
        }

        $setting = ThemeSetting::query()
            ->where('key', $key)
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->firstOrFail();

        $setting->clearMediaCollection($collection);
        $setting->addMediaFromRequest($key)->toMediaCollection($collection);
    }
}
