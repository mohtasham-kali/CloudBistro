<?php

namespace App\Http\Middleware;

use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

class EnsureTenantFeature
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $tenant = app(TenantContext::class)->requireCurrent();
        abort_unless(app(SubscriptionEntitlementService::class)->allows($tenant, $feature), 403, 'This feature is not included in the active restaurant subscription.');
        return $next($request);
    }
}