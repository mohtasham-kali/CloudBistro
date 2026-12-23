<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media') || Schema::hasColumn('media', 'tenant_id')) {
            return;
        }

        Schema::table('media', function (Blueprint $table): void {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained('tenants')
                ->restrictOnDelete();
            $table->index(['tenant_id', 'model_type', 'model_id'], 'media_tenant_owner_index');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('media') || !Schema::hasColumn('media', 'tenant_id')) {
            return;
        }

        Schema::table('media', function (Blueprint $table): void {
            $table->dropIndex('media_tenant_owner_index');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
