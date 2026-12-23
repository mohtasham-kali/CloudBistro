<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_mobile_signing_credentials')) {
            Schema::create('tenant_mobile_signing_credentials', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('app_type', 24);
                $table->string('platform', 16);
                $table->string('credential_type', 32);
                $table->longText('encrypted_payload')->nullable();
                $table->string('fingerprint', 190)->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamp('expires_at')->nullable();
                $table->unsignedBigInteger('uploaded_by_platform_admin_id')->nullable();
                $table->timestamp('rotated_at')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'app_type', 'platform', 'credential_type'], 'tenant_mobile_signing_credential_unique');
                $table->index(['tenant_id', 'platform', 'status'], 'tm_sign_tenant_platform_status_idx');
                $table->foreign('tenant_id', 'tm_sign_tenant_fk')->references('id')->on('tenants')->cascadeOnDelete();
                $table->foreign('uploaded_by_platform_admin_id', 'tm_sign_uploaded_admin_fk')->references('id')->on('platform_admins')->nullOnDelete();
            });
        }

        // Use Laravel's schema grammar so fresh SQLite test databases and
        // MySQL production databases both discover existing foreign keys.
        $foreignKeys = collect(Schema::getForeignKeys('tenant_mobile_signing_credentials'))
            ->flatMap(fn (array $foreignKey) => $foreignKey['columns'] ?? [])
            ->all();

        if (DB::getDriverName() !== 'sqlite' && ! in_array('tenant_id', $foreignKeys, true)) {
            Schema::table('tenant_mobile_signing_credentials', function (Blueprint $table): void {
                $table->foreign('tenant_id', 'tm_sign_tenant_fk')
                    ->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (DB::getDriverName() !== 'sqlite' && ! in_array('uploaded_by_platform_admin_id', $foreignKeys, true)) {
            Schema::table('tenant_mobile_signing_credentials', function (Blueprint $table): void {
                $table->foreign('uploaded_by_platform_admin_id', 'tm_sign_uploaded_admin_fk')
                    ->references('id')->on('platform_admins')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_mobile_signing_credentials');
    }
};
