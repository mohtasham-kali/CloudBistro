<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('assigned_plan_name', 120)->nullable()->after('locale');
            $table->string('subscription_status', 32)->default('not_configured')->after('assigned_plan_name')->index();
            $table->timestamp('subscription_ends_at')->nullable()->after('subscription_status');
            $table->string('app_release_channel', 32)->default('stable')->after('subscription_ends_at');
            $table->string('minimum_app_version', 32)->nullable()->after('app_release_channel');
        });

        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('platform_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('action', 120)->index();
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_id', 120)->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
            $table->index(['platform_admin_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('platform_settings');
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn([
                'assigned_plan_name',
                'subscription_status',
                'subscription_ends_at',
                'app_release_channel',
                'minimum_app_version',
            ]);
        });
    }
};
