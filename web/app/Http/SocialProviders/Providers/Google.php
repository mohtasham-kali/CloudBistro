<?php

namespace App\Http\SocialProviders\Providers;

use App\Enums\Ask;
use App\Enums\Activity;
use App\Enums\Role as EnumRole;
use App\Models\SocialLogin;
use App\Models\TenantGatewayOption;
use App\Models\User;
use App\Services\MenuService;
use App\Services\PermissionService;
use App\Services\SocialLoginAbstract;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class Google extends SocialLoginAbstract
{
    private SocialLogin $provider;
    private array $gatewayOptions;

    public function __construct(MenuService $menuService, PermissionService $permissionService)
    {
        parent::__construct($menuService, $permissionService);

        $tenantId = app(TenantContext::class)->requireCurrent()->getKey();
        $this->provider = SocialLogin::query()->where('slug', 'google')->firstOrFail();
        $this->gatewayOptions = TenantGatewayOption::query()
            ->where('tenant_id', $tenantId)
            ->where('gateway_type', 'social_login')
            ->where('gateway_id', $this->provider->getKey())
            ->get()
            ->mapWithKeys(fn (TenantGatewayOption $option) => [$option->option => $option->value])
            ->all();
    }

    public function status(): bool
    {
        return (int) ($this->gatewayOptions['status'] ?? 0) === Activity::ENABLE
            && !empty($this->gatewayOptions['google_client_id'])
            && !empty($this->gatewayOptions['google_client_secret']);
    }

    private function driver(): GoogleProvider
    {
        if (!$this->status()) {
            throw new Exception('Google sign-in is not configured for this restaurant.', 422);
        }

        return Socialite::buildProvider(GoogleProvider::class, [
            'client_id' => $this->gatewayOptions['google_client_id'],
            'client_secret' => $this->gatewayOptions['google_client_secret'],
            'redirect' => config('app.url') . '/login/google/callback',
        ]);
    }

    public function getUrl(): JsonResponse
    {
        try {
            $url = $this->driver()->stateless()->redirect()->getTargetUrl();
            return new JsonResponse(['url' => $url], 200);
        } catch (Exception $exception) {
            return new JsonResponse(['errors' => ['server_error' => $exception->getMessage()]], 422);
        }
    }

    public function verifySocialLogin(): JsonResponse
    {
        try {
            $socialUser = $this->driver()->stateless()->user();
            $email = $socialUser->getEmail();

            if (blank($email)) {
                return new JsonResponse(['errors' => ['email' => 'The provider did not return an email address.']], 422);
            }

            $user = User::query()->where('email', $email)->first();
            if (!$user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?: $email,
                    'username' => Str::slug($socialUser->getName() ?: $email) . rand(1, 500),
                    'email' => $email,
                    'email_verified_at' => Carbon::now(),
                    'is_guest' => Ask::NO,
                    'password' => Hash::make(Str::random(40)),
                ]);

                $user->assignRole(EnumRole::CUSTOMER);
            }

            return $this->Login($user);
        } catch (Exception $exception) {
            return new JsonResponse(['errors' => ['server_error' => $exception->getMessage()]], 422);
        }
    }
}
