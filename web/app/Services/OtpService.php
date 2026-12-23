<?php

namespace App\Services;

use Exception;
use App\Http\Requests\OtpRequest;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;

class OtpService
{

    /**
     * @throws Exception
     */
    public function list()
    {
        try {
            return app(TenantSettings::class)->group('otp')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @param OtpRequest $request
     * @return
     * @throws Exception
     */
    public function update(OtpRequest $request)
    {
        try {
            app(TenantSettings::class)->group('otp')->set($request->validated());
            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
