<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_google_integrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('provider', 40)->default('google');
            $table->string('status', 32)->default('not_connected');
            $table->string('google_account_email')->nullable();
            $table->string('google_project_id')->nullable();
            $table->string('google_project_number', 40)->nullable();
            $table->json('granted_scopes')->nullable();
            $table->longText('credentials')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'provider'], 'tenant_google_integrations_tenant_provider_unique');
            $table->index(['provider', 'status']);
        });

        Schema::create('tenant_app_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('google_integration_id')->nullable()
                ->constrained('tenant_google_integrations')->nullOnDelete();
            $table->string('app_type', 24);
            $table->string('platform', 16);
            $table->string('application_identifier', 190);
            $table->string('firebase_app_id', 190)->nullable();
            $table->string('oauth_client_id', 255)->nullable();
            $table->string('status', 32)->default('pending');
            $table->longText('configuration')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'app_type', 'platform'], 'tenant_app_registrations_tenant_app_platform_unique');
            $table->unique(['platform', 'application_identifier'], 'tenant_app_registrations_platform_identifier_unique');
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_app_registrations');
        Schema::dropIfExists('tenant_google_integrations');
    }
};
