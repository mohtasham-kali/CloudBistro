<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'status'], 'branches_tenant_status_idx');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'status'], 'items_tenant_status_idx');
        });

        Schema::table('taxes', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'status'], 'taxes_tenant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('taxes', function (Blueprint $table) {
            $table->dropIndex('taxes_tenant_status_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex('items_tenant_status_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropIndex('branches_tenant_status_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
