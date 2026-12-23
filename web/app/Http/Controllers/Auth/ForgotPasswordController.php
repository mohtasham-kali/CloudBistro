<?php

namespace App\Http\Controllers\Auth;

use App\Events\SendResetPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Services\TenantSettings;

class ForgotPasswordController extends Controller
{
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return new JsonResponse(['errors' => $validator->errors()], 422);
        }

        $tenantId = $request->attributes->get('tenant')?->id;
        if ($tenantId === null) {
            return new JsonResponse(['errors' => ['email' => [trans('all.message.email_does_not_exist')]]], 404);
        }

        $user = User::query()->where('tenant_id', $tenantId)->where('email', $request->post('email'))->first();
        if ($user === null) {
            return new JsonResponse([
                'errors' => ['email' => [trans('all.message.email_does_not_exist')]],
            ], 400);
        }

        $digitLimit = max(4, min(8, (int) app(TenantSettings::class)->group('otp')->get('otp_digit_limit', 4)));
        $pin = random_int(10 ** ($digitLimit - 1), (10 ** $digitLimit) - 1);

        DB::table('tenant_password_resets')->updateOrInsert(
            ['tenant_id' => $tenantId, 'email' => $user->email],
            [
                'token' => Hash::make((string) $pin),
                'created_at' => Carbon::now(),
                'verified_at' => null,
            ]
        );

        SendResetPassword::dispatch([
            'tenant_id' => $tenantId,
            'email' => $user->email,
            'pin' => $pin,
        ]);

        return new JsonResponse([
            'message' => trans('all.message.check_your_email_for_code'),
        ], 200);
    }

    public function verifyCode(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return new JsonResponse(['errors' => $validator->errors()], 422);
        }

        $tenantId = $request->attributes->get('tenant')?->id;
        $challenge = $tenantId === null ? null : DB::table('tenant_password_resets')
            ->where('tenant_id', $tenantId)
            ->where('email', $request->post('email'))
            ->first();

        if ($challenge === null || !Hash::check((string) $request->post('code'), $challenge->token)) {
            return new JsonResponse(['errors' => ['code' => [trans('all.message.code_is_invalid')]]], 400);
        }

        $expiryMinutes = max(1, (int) app(TenantSettings::class)->group('otp')->get('otp_expire_time', 10));
        if ($challenge->created_at === null || Carbon::parse($challenge->created_at)->addMinutes($expiryMinutes)->isPast()) {
            DB::table('tenant_password_resets')->where('tenant_id', $tenantId)->where('email', $request->post('email'))->delete();
            return new JsonResponse(['errors' => ['code' => [trans('all.message.code_is_expired')]]], 400);
        }

        DB::table('tenant_password_resets')
            ->where('tenant_id', $tenantId)
            ->where('email', $request->post('email'))
            ->update(['verified_at' => Carbon::now()]);

        return new JsonResponse([
            'message' => trans('all.message.you_can_reset_your_password'),
        ], 200);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:6'],
        ]);

        if ($validator->fails()) {
            return new JsonResponse(['errors' => $validator->errors()], 422);
        }

        $tenantId = $request->attributes->get('tenant')?->id;
        if ($tenantId === null) {
            return new JsonResponse(['errors' => ['email' => [trans('all.message.email_does_not_exist')]]], 404);
        }

        $challenge = DB::table('tenant_password_resets')
            ->where('tenant_id', $tenantId)
            ->where('email', $request->post('email'))
            ->whereNotNull('verified_at')
            ->first();

        $expiryMinutes = max(1, (int) app(TenantSettings::class)->group('otp')->get('otp_expire_time', 10));
        if (
            $challenge === null
            || $challenge->verified_at === null
            || Carbon::parse($challenge->verified_at)->addMinutes($expiryMinutes)->isPast()
        ) {
            return new JsonResponse(['errors' => ['code' => [trans('all.message.code_is_invalid')]]], 400);
        }

        $user = User::query()->where('tenant_id', $tenantId)->where('email', $request->post('email'))->first();
        if ($user === null) {
            return new JsonResponse(['errors' => ['email' => [trans('all.message.email_does_not_exist')]]], 400);
        }

        DB::transaction(function () use ($user, $tenantId, $request): void {
            $user->update(['password' => Hash::make($request->post('password'))]);
            DB::table('tenant_password_resets')
                ->where('tenant_id', $tenantId)
                ->where('email', $user->email)
                ->delete();
        });

        return new JsonResponse([
            'message' => 'Your password has been reset',
        ], 200);
    }
}
