<?php

namespace Database\Seeders;

use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class CookiesTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('cookies')->set([
            'cookies_details_page_id' => null,
            'cookies_summary' => '',
        ]);
    }
}
