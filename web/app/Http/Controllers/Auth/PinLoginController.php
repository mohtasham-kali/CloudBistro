<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Resources\MenuResource;
use App\Http\Resources\PermissionResource;
use App\Http\Resources\UserResource;
use App\Libraries\AppLibrary;
use App\Models\User;
use App\Services\DefaultAccessService;
use App\Services\MenuService;
use App\Services\PermissionService;
use App\Services\TenantSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class PinLoginController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly PermissionService $permissionService,
        private readonly DefaultAccessService $defaultAccessService,
    ) {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);
        $tenantId = $request->attributes->get('tenant')?->id;
        if (!$tenantId) {
            return response()->json(['errors' => ['validation' => 'Restaurant context is required.']], 404);
        }

        $rateKey = 'restaurant-pin:'.$tenantId.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return response()->json(['errors' => ['validation' => 'Too many incorrect PIN attempts. Try again in 15 minutes.']], 429);
        }

        $lookup = hash_hmac('sha256', $data['pin'], (string) config('app.key'));
        $user = User::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', Status::ACTIVE)
            ->where('login_pin_lookup', $lookup)
            ->first();

        if (!$user || !$user->login_pin_hash) {
            RateLimiter::hit($rateKey, 900);
            return response()->json(['errors' => ['validation' => 'The PIN is incorrect.']], 400);
        }

        if ($user->login_pin_locked_until && $user->login_pin_locked_until->isFuture()) {
            return response()->json(['errors' => ['validation' => 'PIN login is temporarily locked. Try again later.']], 429);
        }

        if (!Hash::check($data['pin'], $user->login_pin_hash)) {
            RateLimiter::hit($rateKey, 900);
            $attempts = (int) $user->login_pin_failed_attempts + 1;
            $user->forceFill([
                'login_pin_failed_attempts' => $attempts >= 5 ? 0 : $attempts,
                'login_pin_locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
            ])->save();

            return response()->json(['errors' => ['validation' => 'The PIN is incorrect.']], 400);
        }

        RateLimiter::clear($rateKey);
        $user->forceFill(['login_pin_failed_attempts' => 0, 'login_pin_locked_until' => null])->save();
        Auth::guard('web')->login($user);

        $branchId = $user->branch_id;
        if ((int) $branchId === 0) {
            $branchId = app(TenantSettings::class)->group('site')->get('site_default_branch');
        }
        // Saving the last-used branch is a convenience, not an authentication
        // requirement. A stale/missing default_access schema or branch setting
        // must never turn a valid restaurant PIN into a 500 response.
        if ($branchId !== null && (int) $branchId > 0) {
            try {
                $this->defaultAccessService->storeOrUpdate(['branch_id' => $branchId]);
            } catch (\Throwable $exception) {
                Log::warning('Restaurant PIN login could not persist the default branch preference.', [
                    'tenant_id' => $tenantId,
                    'user_id' => $user->id,
                    'exception' => $exception,
                ]);
            }
        }

        $user->refresh();
        abort_unless(isset($user->roles[0]), 403, 'The restaurant account has no assigned role.');
        $token = $user->createToken('auth_token')->plainTextToken;
        $permission = PermissionResource::collection($this->permissionService->permission($user->roles[0]));
        $menus = MenuResource::collection(collect($this->menuService->menu($user->roles[0])));
        $defaultPermission = AppLibrary::defaultPermission($permission);
        $defaultMenu = (object) AppLibrary::defaultMenu($this->menuService->menu($user->roles[0]), $defaultPermission);

        return response()->json([
            'message' => trans('all.message.login_success'),
            'token' => $token,
            'branch_id' => (int) $user->branch_id,
            'user' => new UserResource($user),
            'menu' => $menus,
            'permission' => $permission,
            'defaultPermission' => $defaultPermission,
            'defaultMenu' => $defaultMenu,
        ], 201);
    }
}
