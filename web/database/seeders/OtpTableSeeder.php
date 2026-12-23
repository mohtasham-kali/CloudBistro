<?php

namespace Database\Seeders;

use App\Enums\OtpDigitLimit;
use App\Enums\OtpExpireTime;
use App\Enums\OtpType;
use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class OtpTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('otp')->set([
            'otp_type' => (string) OtpType::BOTH,
            'otp_digit_limit' => (string) OtpDigitLimit::FOUR,
            'otp_expire_time' => (string) OtpExpireTime::TEN,
        ]);
    }
}
