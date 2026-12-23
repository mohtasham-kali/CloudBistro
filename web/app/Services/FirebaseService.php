<?php

namespace App\Services;


use Exception;
use GuzzleHttp\Client;
use App\Models\NotificationSetting;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Log;
use App\Services\TenantSettings;
use Google\Auth\Credentials\ServiceAccountCredentials;

class FirebaseService
{
    public function __construct(private TenantSettings $tenantSettings, private TenantContext $tenantContext)
    {
    }

    public $filePath;

    public function sendNotification($data, $fcmTokens, $topicName): void
    {

        try {
            $notification = $this->tenantSettings->group('notification')->all();

            $url = 'https://fcm.googleapis.com/v1/projects/' . $notification['notification_fcm_project_id'] . '/messages:send';
            $accessToken = $this->getAccessToken();

            $client  = new Client();
            $headers = [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type'  => 'application/json',
            ];
            foreach ($fcmTokens as $fcmToken) {
                try {
                    $payload = [
                        'message' => [
                            'token'        => $fcmToken,
                            'notification' => [
                                'title' => $data->title,
                                'body'  => $data->description,
                                'image' => $data->image ?? null,
                            ],
                            'data' => [
                                'title'     => $data->title,
                                'body'      => $data->description,
                                'sound'     => 'default',
                                'image'     => $data->image ?? null,
                                'topicName' => $topicName,
                            ],
                            'webpush' => [
                                "headers" => ["Urgency" => "high"]
                            ],
                        ],
                    ];

                    $result = $client->post($url, [
                        'headers' => $headers,
                        "body"    => json_encode($payload)
                    ]);
                } catch (Exception $ex) {
                    if (str_contains($ex->getMessage(), 'SenderId mismatch') || str_contains($ex->getMessage(), 'UNREGISTERED')) {
                        Log::warning(trans('all.message.invalid_fcm_token_skipped') . $fcmToken);
                        continue;
                    }
                    continue;
                }
            }
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    function getAccessToken()
    {

        $tenant = $this->tenantContext->requireCurrent();
        $setting = NotificationSetting::query()
            ->where('key', 'notification_fcm_json_file')
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->firstOrFail();
        $media = $setting->getFirstMedia('notification-file');
        if (!$media || !is_file($media->getPath())) {
            throw new Exception(trans('all.message.service_account_key_file_not_found'), 422);
        }

        $this->filePath = $media->getPath();

        $SCOPES = ['https://www.googleapis.com/auth/cloud-platform'];

        $credentials = new ServiceAccountCredentials($SCOPES, $this->filePath);
        $token = $credentials->fetchAuthToken();

        if (isset($token['access_token'])) {
            return $token['access_token'];
        } else {
            throw new Exception(trans('all.message.failed_to_fetch_access_token'), 422);
        }
    }
}