<?php

namespace Database\Seeders;

use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class NotificationTableSeederTwo extends Seeder
{
    public function run(): void
    {
        $settings = app(TenantSettings::class)->group('notification');
        $settings->forget(['notification_fcm_secret_key']);
        $settings->set(['notification_fcm_json_file' => '']);
    }
}
