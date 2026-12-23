<?php

namespace App\Services;

use Exception;
use App\Models\NotificationSetting;
use Illuminate\Support\Facades\Log;
use Dipokhalder\EnvEditor\EnvEditor;
use App\Libraries\QueryExceptionLibrary;
use App\Http\Requests\NotificationRequest;
use App\Support\Tenancy\TenantContext;

class NotificationService
{
    public function __construct(
        private EnvEditor $envService,
        private TenantSettings $tenantSettings,
        private TenantContext $tenantContext
    ) {
    }

    public function list()
    {
        try {
            return $this->tenantSettings->group('notification')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(NotificationRequest $request)
    {
        try {
            if ($this->envService->getValue('DEMO')) {
                throw new Exception(trans('all.message.feature_disable'), 422);
            }

            // Firebase web-worker configuration is a shared public asset. Never
            // rewrite it with one tenant's credentials; tenant delivery config
            // must be resolved server-side from the tenant-owned settings.
            $settings = $request->safe()->except('notification_fcm_json_file');
            $this->tenantSettings->group('notification')->set($settings);

            if ($request->hasFile('notification_fcm_json_file')) {
                $tenant = $this->tenantContext->requireCurrent();
                $setting = NotificationSetting::query()
                    ->where('key', 'notification_fcm_json_file')
                    ->where('settingable_type', $tenant->getMorphClass())
                    ->where('settingable_id', $tenant->getKey())
                    ->firstOrFail();

                $newFilename = 'service-account-file.' . $request->file('notification_fcm_json_file')->getClientOriginalExtension();
                $setting->clearMediaCollection('notification-file');
                $setting->addMedia($request->file('notification_fcm_json_file'))
                    ->usingFileName($newFilename)
                    ->toMediaCollection('notification-file', 'local');
            }

            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
