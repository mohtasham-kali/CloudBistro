<?php

namespace App\Services;


use Exception;
use Illuminate\Support\Facades\Log;
use Dipokhalder\EnvEditor\EnvEditor;
use App\Http\Requests\LicenseRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Access\AuthorizationException;
use App\Libraries\QueryExceptionLibrary;
use Dipokhalder\Settings\Facades\Settings;

class LicenseService
{
    public EnvEditor $envService;

    public function __construct(EnvEditor $envEditor)
    {
        $this->envService = $envEditor;
    }

    /**
     * @throws Exception
     */
    public function list()
    {
        $this->assertPlatformAdministrator();

        try {
            return Settings::group('license')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @param LicenseRequest $request
     * @return
     * @throws Exception
     */
    public function update(LicenseRequest $request)
    {
        $this->assertPlatformAdministrator();

        try {
            Settings::group('license')->set($request->validated());
            $this->envService->addData(['VITE_API_KEY' => $request->license_key]);
            Artisan::call('optimize:clear');
            return true;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function assertPlatformAdministrator(): void
    {
        $administrator = Auth::guard('platform_admin')->user();

        if (!$administrator || !$administrator->is_active || $administrator->role !== 'super_admin') {
            throw new AuthorizationException('Only active Super Admins may manage the platform license.');
        }
    }
}
