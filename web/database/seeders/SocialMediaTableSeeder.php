<?php

namespace Database\Seeders;

use App\Services\TenantSettings;
use Illuminate\Database\Seeder;

class SocialMediaTableSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantSettings::class)->group('social_media')->set([
            'social_media_facebook' => '',
            'social_media_youtube' => '',
            'social_media_instagram' => '',
            'social_media_twitter' => '',
        ]);
    }
}
