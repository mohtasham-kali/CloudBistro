<?php

namespace App\Services;

use Exception;
use Carbon\Carbon;
use App\Models\Otp;
use App\Enums\OtpType;
use App\Events\SendSmsCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\VerifyPhoneRequest;

class OtpManagerService
{

    /**
     * @throws Exception
     */
    public function otp(Request $request) : bool
    {
        try {
            $tenantId = $request->attributes->get('tenant')?->id;
            if ($tenantId === null) {
                throw new Exception('Tenant context is required.', 422);
            }

            $otp = DB::table('otps')->where('tenant_id', $tenantId)->where([
                ['phone', $request->post('phone')],
                ['code', $request->post('code')],
            ]);

            if ($otp->exists()) {
                $otp->delete();
            }

            if (OtpType::SMS == app(TenantSettings::class)->group('otp')->get('otp_type') || OtpType::BOTH == app(TenantSettings::class)->group('otp')->get(
                    'otp_type'
                )) {
                $token = rand(
                    pow(10, (int)app(TenantSettings::class)->group('otp')->get('otp_digit_limit') - 1),
                    pow(10, (int)app(TenantSettings::class)->group('otp')->get('otp_digit_limit')) - 1
                );
            } else {
                $token = rand(pow(10, 4 - 1), pow(10, 4) - 1);
            }

            $otp = Otp::create([
                'tenant_id' => $tenantId,
                'phone' => $request->phone,
                'code' => $request->code,
                'token' => $token,
                'created_at' => now(),
            ]);

            if (!blank($otp)) {
                SendSmsCode::dispatch(
                    ['phone' => $request->post('phone'), 'code' => $request->post('code'), 'token' => $token]
                );
            }

            return true;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function verify(VerifyPhoneRequest $request) : bool
    {
        try {
            if(env('DEMO')) {
                return true;
            }

            $tenantId = $request->attributes->get('tenant')?->id;
            if ($tenantId === null) {
                throw new Exception('Tenant context is required.', 422);
            }

            $otp = DB::table('otps')->where('tenant_id', $tenantId)->where([
                ['phone', $request->post('phone')],
                ['token', $request->post('token')],
            ]);
            if ($otp->exists()) {
                $difference = (int) Carbon::now()->diffInSeconds($otp->first()->created_at);
                if ($difference > (int)app(TenantSettings::class)->group('otp')->get('otp_expire_time') * 60) {
                    throw new Exception(trans('all.message.code_is_expired'), 422);
                } else {
                    $otp->delete();
                    return true;
                }
            } else {
                throw new Exception(trans('all.message.code_is_invalid'), 422);
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
