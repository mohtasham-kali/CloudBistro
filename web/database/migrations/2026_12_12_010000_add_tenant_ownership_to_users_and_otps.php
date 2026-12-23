<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained('tenants')
                ->restrictOnDelete();
            $table->index(['tenant_id', 'email'], 'users_tenant_email_idx');
            $table->index(['tenant_id', 'phone'], 'users_tenant_phone_idx');
        });

        Schema::table('otps', function (Blueprint $table) {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('phone')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->index(['tenant_id', 'phone'], 'otps_tenant_phone_idx');
        });
    }

    public function down(): void
    {
        Schema::table('otps', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex('otps_tenant_phone_idx');
            $table->dropColumn('tenant_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex('users_tenant_email_idx');
            $table->dropIndex('users_tenant_phone_idx');
            $table->dropColumn('tenant_id');
        });
    }
};
