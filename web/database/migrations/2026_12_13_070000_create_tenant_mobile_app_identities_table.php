<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_mobile_app_identities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('app_type', 24);
            $table->string('platform', 16);
            $table->string('application_identifier', 190);
            $table->string('display_name', 80);
            $table->string('api_base_url', 2048)->nullable();
            $table->json('branding')->nullable();
            $table->boolean('firebase_enabled')->default(false);
            $table->foreignId('firebase_registration_id')->nullable()->constrained('tenant_app_registrations')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'app_type', 'platform'], 'tenant_mobile_app_identity_unique');
            $table->unique(['platform', 'application_identifier'], 'mobile_app_identity_platform_identifier_unique');
        });

        // Preserve the existing first restaurant's production identifiers before new tenant IDs are accepted.
        if (DB::table('tenants')->where('id', 1)->exists()) {
            $legacy = [
                ['customer', 'android', 'com.inilabs.foodking', 'Cloud Bistro Customer'],
                ['delivery', 'android', 'com.inilabs.foodking.delivery', 'Cloud Bistro Delivery'],
                ['kiosk', 'android', 'com.inilabs.foodking.kiosk', 'Cloud Bistro Kiosk'],
                ['customer', 'ios', 'com.inilabs.foodking.ios', 'Cloud Bistro Customer'],
                ['delivery', 'ios', 'com.inilabs.foodking.delivery', 'Cloud Bistro Delivery'],
                ['kiosk', 'ios', 'com.inilabs.foodking.kiosk', 'Cloud Bistro Kiosk'],
            ];
            foreach ($legacy as [$appType, $platform, $identifier, $displayName]) {
                DB::table('tenant_mobile_app_identities')->insertOrIgnore([
                    'tenant_id' => 1,
                    'app_type' => $appType,
                    'platform' => $platform,
                    'application_identifier' => $identifier,
                    'display_name' => $displayName,
                    'api_base_url' => null,
                    'branding' => null,
                    'firebase_enabled' => false,
                    'firebase_registration_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Preserve application identifiers already registered with the tenant's Firebase project.
        if (Schema::hasTable('tenant_app_registrations')) {
            DB::table('tenant_app_registrations')->orderBy('id')->get()->each(function ($registration): void {
                $tenantName = DB::table('tenants')->where('id', $registration->tenant_id)->value('name') ?: 'Restaurant';
                DB::table('tenant_mobile_app_identities')->insertOrIgnore([
                    'tenant_id' => $registration->tenant_id,
                    'app_type' => $registration->app_type,
                    'platform' => $registration->platform,
                    'application_identifier' => $registration->application_identifier,
                    'display_name' => $tenantName.' '.ucfirst($registration->app_type),
                    'api_base_url' => null,
                    'branding' => null,
                    'firebase_enabled' => $registration->firebase_app_id !== null,
                    'firebase_registration_id' => $registration->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('tenant_mobile_app_identities')
                    ->where('tenant_id', $registration->tenant_id)
                    ->where('app_type', $registration->app_type)
                    ->where('platform', $registration->platform)
                    ->where('application_identifier', $registration->application_identifier)
                    ->update([
                        'firebase_enabled' => $registration->firebase_app_id !== null,
                        'firebase_registration_id' => $registration->id,
                        'updated_at' => now(),
                    ]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_mobile_app_identities');
    }
};
