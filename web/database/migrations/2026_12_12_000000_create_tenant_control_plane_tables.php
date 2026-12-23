<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('slug', 120)->unique();
            $table->string('status', 32)->default('provisioning')->index();
            $table->string('timezone', 64)->nullable();
            $table->string('locale', 16)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenant_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('domain', 253);
            $table->char('domain_hash', 64)->unique();
            $table->boolean('is_primary')->default(false);
            $table->string('status', 32)->default('pending')->index();
            $table->char('verification_token_hash', 64)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('tenant_app_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('app_type', 32);
            $table->string('platform', 16);
            $table->string('bundle_identifier', 191);
            $table->char('installation_key_hash', 64)->nullable()->unique();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'app_type', 'status'], 'tenant_apps_tenant_type_status_idx');
            $table->index(['bundle_identifier', 'platform'], 'tenant_apps_bundle_platform_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_app_installations');
        Schema::dropIfExists('tenant_domains');
        Schema::dropIfExists('tenants');
    }
};
