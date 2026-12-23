<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\TenantSettings;
use Illuminate\Http\JsonResponse;

class FirebaseConfigController extends Controller
{
    public function __construct(private TenantSettings $tenantSettings)
    {
    }

    public function show(): JsonResponse
    {
        $settings = $this->tenantSettings->group('notification')->all();

        return response()->json([
            'apiKey' => $settings['notification_fcm_api_key'] ?? '',
            'authDomain' => $settings['notification_fcm_auth_domain'] ?? '',
            'projectId' => $settings['notification_fcm_project_id'] ?? '',
            'storageBucket' => $settings['notification_fcm_storage_bucket'] ?? '',
            'messagingSenderId' => $settings['notification_fcm_messaging_sender_id'] ?? '',
            'appId' => $settings['notification_fcm_app_id'] ?? '',
            'measurementId' => $settings['notification_fcm_measurement_id'] ?? '',
            'vapidKey' => $settings['notification_fcm_public_vapid_key'] ?? '',
        ]);
    }
}
