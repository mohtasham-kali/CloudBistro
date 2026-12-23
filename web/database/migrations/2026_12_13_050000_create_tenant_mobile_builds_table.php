<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_mobile_builds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('requested_by_platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->string('app_type', 24);
            $table->string('platform', 16);
            $table->string('status', 24)->default('queued');
            $table->string('version', 40);
            $table->unsignedInteger('build_number');
            $table->string('artifact_name')->nullable();
            $table->string('artifact_path')->nullable();
            $table->unsignedBigInteger('artifact_size')->nullable();
            $table->char('artifact_sha256', 64)->nullable();
            $table->json('configuration_snapshot');
            $table->longText('build_log')->nullable();
            $table->text('failure_reason')->nullable();
            $table->string('runner_job_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('publication_channel', 40)->nullable();
            $table->text('publication_url')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'app_type', 'platform', 'created_at'], 'tenant_mobile_builds_history_idx');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_mobile_builds');
    }
};
