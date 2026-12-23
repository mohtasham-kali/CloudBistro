<?php

namespace Database\Seeders;

use App\Enums\Activity;
use App\Enums\CurrencyPosition;
use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class SiteTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('site')->set([
            'site_date_format' => 'd-m-Y',
            'site_time_format' => 'h:i A',
            'site_default_timezone' => 'Asia/Dhaka',
            'site_default_ai_agent' => 0,
            'site_default_branch' => 1,
            'site_default_currency' => 1,
            'site_default_currency_symbol' => '$',
            'site_currency_position' => CurrencyPosition::LEFT,
            'site_digit_after_decimal_point' => '2',
            'site_email_verification' => Activity::ENABLE,
            'site_phone_verification' => Activity::DISABLE,
            'site_default_language' => 1,
            'site_google_map_key' => '',
            'site_android_app_link' => '',
            'site_ios_app_link' => '',
            'site_copyright' => '',
            'site_language_switch' => Activity::ENABLE,
            'site_app_debug' => Activity::DISABLE,
            'site_auto_update' => Activity::DISABLE,
            'site_online_payment_gateway' => Activity::DISABLE,
            'site_default_sms_gateway' => 0,
            'site_guest_login' => Activity::ENABLE,
            'site_default_phone_digit_length' => 10,
        ]);
    }
}
