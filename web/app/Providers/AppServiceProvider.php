<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use App\Models\TenantDomain;
use App\Models\TenantAppInstallation;
use App\Support\Platform\PlatformAudit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped bindings are flushed between HTTP requests and queue jobs.
        $this->app->scoped(TenantContext::class, fn () => new TenantContext());
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        foreach ([TenantDomain::class => 'tenant.domain', TenantAppInstallation::class => 'tenant.app_installation'] as $model => $prefix) {
            $model::saved(function ($record) use ($prefix): void {
                if (Auth::guard('platform_admin')->check()) {
                    app(PlatformAudit::class)->record($prefix.'.updated', $record, [
                        'status' => $record->status,
                        'domain' => $record instanceof TenantDomain ? $record->domain : null,
                        'app_type' => $record instanceof TenantAppInstallation ? $record->app_type : null,
                        'platform' => $record instanceof TenantAppInstallation ? $record->platform : null,
                    ], $record->tenant_id);
                }
            });

            $model::deleted(function ($record) use ($prefix): void {
                if (Auth::guard('platform_admin')->check()) {
                    app(PlatformAudit::class)->record($prefix.'.deleted', $record, [], $record->tenant_id);
                }
            });
        }
    }
}
