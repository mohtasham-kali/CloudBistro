<?php

namespace Database\Seeders;

use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class ThemeTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('theme')->set([
            'theme_logo' => '',
            'theme_favicon_logo' => '',
            'theme_footer_logo' => '',
            'theme_app_logo' => '',
            'theme_app_name' => null,
            'theme_tagline' => null,
            'theme_primary_color' => '#FF006B',
            'theme_secondary_color' => '#1F2937',
        ]);
    }
}
