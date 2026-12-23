<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\Status;
use App\Models\Analytic;
use App\Models\TenantDomain;
use App\Models\ThemeSetting;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

class RootController extends Controller
{
    public function index(Request $request)
    {
        $tenant = app(TenantContext::class)->requireCurrent();

        $platformHosts = config('tenancy.platform_hosts', []);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $platformHosts[] = $appHost;
        }
        $platformHosts = array_map(
            static fn ($host) => strtolower(rtrim((string) $host, '.')),
            $platformHosts
        );
        $isPlatformHost = in_array(strtolower(rtrim($request->getHost(), '.')), $platformHosts, true);

        // Restaurant administrators and Super Admin support sessions use the
        // tenant dashboard on the shared application host, not the public storefront.
        // The SPA may still request /home after authenticating; normalize that entry
        // point before the storefront-domain isolation rule is evaluated.
        if ($isPlatformHost && $request->is('home') && $request->session()->has('restaurant_portal_tenant')) {
            return redirect()->route('tenant.dashboard');
        }

        // Public storefront pages belong on the tenant's verified primary domain,
        // never on the shared Cloud Bistro application host.
        $storefrontPaths = [
            'home', 'menu', 'offers', 'offers/*', 'page/*',
            'edit-profile', 'my-orders', 'my-orders/*', 'chat', 'address',
            'change-password', 'checkout', 'search', 'signup', 'signup/*',
            'guest-login', 'guest-login/*',
        ];

        if ($isPlatformHost) {
            foreach ($storefrontPaths as $path) {
                if ($request->is($path)) {
                    $primaryDomain = TenantDomain::query()
                        ->where('tenant_id', $tenant->getKey())
                        ->where('status', TenantDomain::STATUS_VERIFIED)
                        ->whereNotNull('verified_at')
                        ->where('is_primary', true)
                        ->first();

                    abort_unless($primaryDomain && $tenant->isActive(), 404, 'This restaurant has no published landing page.');

                    return redirect()->away('https://' . $primaryDomain->domain . $request->getRequestUri());
                }
            }
        }

        $analytics = Analytic::with('analyticSections')->where(['status' => Status::ACTIVE])->get();
        $themeFavicon = ThemeSetting::query()
            ->where('key', 'theme_favicon_logo')
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->first();
        $favicon = $themeFavicon?->faviconLogo ?? asset('images/theme/theme-favicon-logo.png');

        $supportMode = (bool) $request->session()->get('support_mode', false);
        $supportLoginPayload = $supportMode
            ? $request->session()->pull('support_login_payload')
            : $request->session()->pull('restaurant_login_payload');

        return view('master', [
            'analytics' => $analytics,
            'favicon' => $favicon,
            'tenantPublicId' => $tenant->public_id,
            'supportLoginPayload' => $supportLoginPayload,
            'supportMode' => $supportMode,
            'restaurantPortalMode' => $request->session()->has('restaurant_portal_tenant'),
        ]);
    }
}
