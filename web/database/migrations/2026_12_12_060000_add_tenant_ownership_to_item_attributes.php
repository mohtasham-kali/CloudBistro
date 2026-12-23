<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_attributes', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'status'], 'item_attributes_tenant_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('item_attributes', function (Blueprint $table): void {
            $table->dropIndex('item_attributes_tenant_status_index');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
