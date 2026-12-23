<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\TenantAppInstallation;
use App\Models\User;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use App\Models\TenantDomain;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Spatie\Permission\PermissionRegistrar;

class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly PermissionRegistrar $permissionRegistrar
    )
    {
    }

    public function handle(Request $request, Closure $next)
    {
        // Defensively clear any stale state before resolving this request.
        $this->tenantContext->clear();
        $this->permissionRegistrar->setPermissionsTeamId(null);
        // A verified custom domain is the preferred browser identity.
        // Mobile clients use a registered, public installation UUID to select
        // their restaurant. This UUID is NOT an authentication credential.
        // Never accept tenant_id or an arbitrary tenant header.
        $host = strtolower(rtrim($request->getHost(), '.'));

        // Restaurant API traffic stays on central platform hosts. Storefront HTML
        // may use a custom host, while its VITE_HOST points API requests centrally.
        if ($request->is('api/*') && !$this->isPlatformHost($host)) {
            throw new NotFoundHttpException('The requested restaurant is unavailable.');
        }
        $domain = TenantDomain::query()
            ->where('domain_hash', hash('sha256', $host))
            ->first();

        $domainTenant = null;
        if ($domain !== null) {
            if (!$domain->isVerified()) {
                throw new NotFoundHttpException('The requested restaurant is unavailable.');
            }

            $domainTenant = $domain->tenant;
        }

        $installationTenant = null;
        $installationId = $request->header('X-Tenant-Installation');

        if (is_string($installationId) && $installationId !== '') {
            $installation = TenantAppInstallation::query()
                ->where('public_id', $installationId)
                ->where('status', TenantAppInstallation::STATUS_ACTIVE)
                ->first();

            if ($installation === null) {
                throw new NotFoundHttpException('The requested restaurant is unavailable.');
            }

            $installationTenant = $installation->tenant;
        }

        // If both forms of identity are supplied, they must identify the same
        // tenant. This prevents a mismatched host/app configuration.
        if (
            $domainTenant !== null
            && $installationTenant !== null
            && $domainTenant->isNot($installationTenant)
        ) {
            throw new NotFoundHttpException('The requested restaurant is unavailable.');
        }

        $pathTenant = null;
        $tenantIdentifier = $request->route('tenantIdentifier');
        if (is_string($tenantIdentifier) && $tenantIdentifier !== '') {
            // The opaque UUID is a selector only; Sanctum remains the authentication factor.
            if (!$this->isPlatformHost($host)) {
                throw new NotFoundHttpException('The requested restaurant is unavailable.');
            }
            $pathTenant = Tenant::query()->where('public_id', $tenantIdentifier)->first();
            if ($pathTenant === null) {
                throw new NotFoundHttpException('The requested restaurant is unavailable.');
            }
        }

        $sessionTenant = null;
        if (!$request->is('api/*') && $request->hasSession()) {
            $sessionPublicId = $request->session()->get('restaurant_portal_tenant');
            if (is_string($sessionPublicId) && $sessionPublicId !== '') {
                $sessionTenant = Tenant::query()->where('public_id', $sessionPublicId)->first();
            }
        }

        $resolvedIdentities = array_values(array_filter([$domainTenant, $installationTenant, $pathTenant, $sessionTenant]));
        if (count($resolvedIdentities) > 1) {
            $selected = $resolvedIdentities[0];
            foreach (array_slice($resolvedIdentities, 1) as $identity) {
                if ($selected->isNot($identity)) {
                    throw new NotFoundHttpException('The requested restaurant is unavailable.');
                }
            }
        }

        $tenant = $domainTenant ?? $installationTenant ?? $pathTenant ?? $sessionTenant;

        // The central restaurant dashboard API does not have a restaurant
        // hostname or mobile installation header. Resolve its tenant only from
        // a valid Sanctum bearer token; never trust a caller-supplied tenant ID.
        if ($tenant === null) {
            if (!$this->isPlatformHost($host)) {
                throw new NotFoundHttpException('The requested restaurant is unavailable.');
            }

            if ($request->routeIs('payment.*')) {
                $tenant = $this->tenantFromPaymentOrder($request);
            }

            if ($tenant === null) {
                $tenant = $this->tenantFromBearerToken($request);
            }
        }

        if (!$tenant instanceof Tenant || !$tenant->isActive()) {
            if (!$request->is('api/*') && $this->isPlatformHost($host) && !$request->routeIs('payment.*')) {
                return redirect()->route('restaurant.login');
            }

            throw new NotFoundHttpException('The requested restaurant is unavailable.');
        }

        if ($domain !== null
            && $domain->domain_type !== TenantDomain::TYPE_PLATFORM_SUBDOMAIN
            && !app(SubscriptionEntitlementService::class)->allows($domainTenant, 'custom_domain')) {
            throw new NotFoundHttpException('The requested restaurant domain is not included in its subscription.');
        }

        $this->tenantContext->set($tenant);
        $this->permissionRegistrar->setPermissionsTeamId($tenant->getKey());
        $request->attributes->set('tenant', $tenant);

        try {
            return $next($request);
        } finally {
            // Do not let long-lived workers or tests inherit another request's tenant.
            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->tenantContext->clear();
        }
    }

    private function tenantFromBearerToken(Request $request): ?Tenant
    {
        $plainTextToken = $request->bearerToken();
        if (!is_string($plainTextToken) || $plainTextToken === '') {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($plainTextToken);
        if ($accessToken === null) {
            return null;
        }

        if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
            return null;
        }

        $configuredExpiration = config('sanctum.expiration');
        if ($configuredExpiration && $accessToken->created_at
            && $accessToken->created_at->copy()->addMinutes((int) $configuredExpiration)->isPast()) {
            return null;
        }

        $tokenableClass = Relation::getMorphedModel($accessToken->tokenable_type)
            ?? $accessToken->tokenable_type;

        if (!is_string($tokenableClass) || !is_a($tokenableClass, User::class, true)) {
            return null;
        }

        // Read only the tenant owner ID without invoking the tenant-scoped User
        // model before the tenant context has been established.
        $userTenantId = DB::table('users')
            ->where('id', $accessToken->tokenable_id)
            ->whereNull('deleted_at')
            ->where('status', Status::ACTIVE)
            ->value('tenant_id');

        if (!$userTenantId) {
            return null;
        }

        return Tenant::query()->find($userTenantId);
    }



    private function isPlatformHost(string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));
        $platformHosts = config('tenancy.platform_hosts', []);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (is_string($appHost) && $appHost !== '') {
            $platformHosts[] = $appHost;
        }

        if (app()->environment('local', 'testing')) {
            $platformHosts = array_merge($platformHosts, ['localhost', '127.0.0.1', '::1']);
        }

        $platformHosts = array_map(
            static fn ($value) => strtolower(rtrim((string) $value, '.')),
            $platformHosts
        );

        return in_array($host, $platformHosts, true);
    }



    private function tenantFromPaymentOrder(Request $request): ?Tenant
    {
        $orderParameter = $request->route('order');
        $orderId = is_object($orderParameter) && method_exists($orderParameter, 'getKey')
            ? $orderParameter->getKey()
            : $orderParameter;

        if (!is_numeric($orderId) || (int) $orderId < 1) {
            return null;
        }

        // Payment return URLs cannot carry the mobile installation header or
        // customer bearer token. The order's persisted tenant owner is the only
        // tenant selector accepted on the public payment callback routes.
        $tenantId = DB::table('orders')
            ->where('id', (int) $orderId)
            ->value('tenant_id');

        return $tenantId ? Tenant::query()->find($tenantId) : null;
    }


}
