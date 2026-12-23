<?php

namespace Database\Seeders;

use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class CompanyTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('company')->set([
            'company_name' => 'Restaurant #1',
            'company_email' => '',
            'company_phone' => '',
            'company_website' => '',
            'company_city' => '',
            'company_state' => '',
            'company_country_code' => '',
            'company_zip_code' => '',
            'company_address' => '',
        ]);
    }
}
