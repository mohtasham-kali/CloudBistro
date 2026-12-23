<?php

namespace App\Http\Controllers\Platform;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Analytic;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Models\ThemeSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class RestaurantPortalController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly PermissionRegistrar $permissionRegistrar
    ) {
    }

    public function login(Request $request)
    {
        $normalizeHost = static fn (string $value): string => strtolower(preg_replace('/^www\\./', '', rtrim($value, '.')));
        $host = $normalizeHost($request->getHost());
        $allowedHosts = config('tenancy.platform_hosts', []);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $allowedHosts[] = $appHost;
        }
        if (app()->environment('local', 'testing')) {
            $allowedHosts = array_merge($allowedHosts, ['localhost', '127.0.0.1', '::1']);
        }
        $allowedHosts = array_map(static fn ($value) => $normalizeHost((string) $value), $allowedHosts);

        // Preserve the existing customer login experience on verified restaurant domains.
        if (!in_array($host, $allowedHosts, true)) {
            $domain = TenantDomain::query()
                ->where('domain_hash', hash('sha256', $host))
                ->first();
            abort_unless($domain && $domain->isVerified(), 404);
            $tenant = $domain->tenant;
            abort_unless($tenant && $tenant->isActive(), 404);

            return $this->renderTenantApp($tenant);
        }

        $publicId = $request->session()->get('restaurant_portal_tenant');
        if (!$publicId) {
            return response()->view('platform.restaurant-login');
        }

        $tenant = Tenant::query()->where('public_id', $publicId)->first();
        if (!$tenant || !$tenant->isActive()) {
            $request->session()->forget('restaurant_portal_tenant');
            return response()->view('platform.restaurant-login', [
                'notice' => 'Select an active restaurant to continue.',
            ]);
        }

        if ((bool) $request->session()->get('support_mode', false)) {
            return $this->renderTenantApp($tenant, $request->session()->get('support_login_payload'), true, true);
        }
        $payload = $request->session()->get('restaurant_login_payload');
        return $payload
            ? $this->renderTenantApp($tenant, $payload, false, true)
            : response()->view('platform.restaurant-login', ['tenant' => $tenant]);
    }

    private function renderTenantApp(Tenant $tenant, ?array $supportLoginPayload = null, bool $supportMode = false, bool $restaurantPortalMode = false)
    {
        $this->tenantContext->set($tenant);
        $this->permissionRegistrar->setPermissionsTeamId($tenant->id);

        try {
            $analytics = Analytic::with('analyticSections')
                ->where(['status' => Status::ACTIVE])->get();
            $themeFavicon = ThemeSetting::query()
                ->where('key', 'theme_favicon_logo')
                ->where('settingable_type', $tenant->getMorphClass())
                ->where('settingable_id', $tenant->getKey())
                ->first();
            $favicon = $themeFavicon?->faviconLogo ?? asset('images/theme/theme-favicon-logo.png');

            return response(
                view('master', [
                    'analytics' => $analytics,
                    'favicon' => $favicon,
                    'tenantPublicId' => $tenant->public_id,
                    'supportLoginPayload' => $supportLoginPayload,
                    'supportMode' => $supportMode,
                    'restaurantPortalMode' => $restaurantPortalMode,
                ])->render()
            )->header('Content-Type', 'text/html; charset=UTF-8');
        } finally {
            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->tenantContext->clear();
        }
    }

    public function select(Request $request)
    {
        $data = $request->validate([
            'restaurant' => ['required', 'string', 'max:120'],
        ]);

        $tenant = Tenant::query()
            ->where('slug', strtolower(trim($data['restaurant'])))
            ->first();

        if (!$tenant || !$tenant->isActive()) {
            return back()->withErrors([
                'restaurant' => 'Restaurant not found or not yet active. Check the restaurant code with Cloud Bistro.',
            ])->withInput();
        }

        $request->session()->put('restaurant_portal_tenant', $tenant->public_id);
        return redirect()->route('restaurant.login');
    }

    public function authenticate(Request $request)
    {
        $mode = $request->input('login_method', 'email');
        abort_unless(in_array($mode, ['email', 'pin'], true), 422);

        if ($mode === 'email') {
            $data = $request->validate([
                'email' => ['required', 'email', 'max:190'],
                'password' => ['required', 'string'],
            ]);
            $rateKey = 'restaurant-portal-email:'.hash('sha256', strtolower(trim($data['email'])).'|'.$request->ip());
        } else {
            $data = $request->validate(['pin' => ['required', 'digits:6']]);
            $rateKey = 'restaurant-portal-pin:'.$request->ip();
        }

        if (RateLimiter::tooManyAttempts($rateKey, $mode === 'pin' ? 5 : 8)) {
            return back()->withErrors([
                'credentials' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($rateKey).' seconds.',
            ])->withInput($request->only('login_method', 'email'));
        }

        if ($mode === 'email') {
            $account = User::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('status', Status::ACTIVE)
                ->where('email', strtolower(trim($data['email'])))
                ->get()
                ->first(fn ($user) => Hash::check($data['password'], $user->password));
        } else {
            $lookup = hash_hmac('sha256', $data['pin'], (string) config('app.key'));
            $matches = User::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('status', Status::ACTIVE)
                ->where('login_pin_lookup', $lookup)
                ->get();
            $account = $matches->count() === 1 && $matches->first()->login_pin_hash
                && Hash::check($data['pin'], $matches->first()->login_pin_hash)
                    ? $matches->first() : null;
        }

        $tenant = $account ? Tenant::query()->whereKey($account->tenant_id)->first() : null;
        if (!$account || !$tenant || !$tenant->isActive()) {
            RateLimiter::hit($rateKey, 900);
            return back()->withErrors(['credentials' => 'Email/password or PIN is incorrect, or this restaurant is inactive.'])
                ->withInput($request->only('login_method', 'email'));
        }

        $tenantKey = 'restaurant-portal-login:'.$tenant->id.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($tenantKey, 8)) {
            return back()->withErrors(['credentials' => 'Too many attempts. Try again later.'])->withInput();
        }

        $this->tenantContext->set($tenant);
        $this->permissionRegistrar->setPermissionsTeamId($tenant->id);
        try {
            $request->attributes->set('tenant', $tenant);
            $request->session()->put('restaurant_portal_tenant', $tenant->public_id);
            $response = $mode === 'pin'
                ? app(\App\Http\Controllers\Auth\PinLoginController::class)->login($request)
                : app(\App\Http\Controllers\Auth\LoginController::class)->login($request);
            $payload = $response->getData(true);
            if ($response->getStatusCode() !== 201 || empty($payload['token'])) {
                RateLimiter::hit($tenantKey, 900);
                RateLimiter::hit($rateKey, 900);
                return back()->withErrors(['credentials' => data_get($payload, 'errors.validation', 'Invalid restaurant credentials.')])
                    ->withInput($request->only('login_method', 'email'));
            }
            RateLimiter::clear($rateKey);
            $request->session()->regenerate();
            $request->session()->put('restaurant_portal_tenant', $tenant->public_id);
            $request->session()->put('restaurant_login_payload', $payload);
        } finally {
            Auth::guard('web')->logout();
            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->tenantContext->clear();
        }

        return redirect()->route('restaurant.login');
    }

    public function changeRestaurant(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->forget(['restaurant_portal_tenant', 'restaurant_login_payload']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('restaurant.login');
    }
}
