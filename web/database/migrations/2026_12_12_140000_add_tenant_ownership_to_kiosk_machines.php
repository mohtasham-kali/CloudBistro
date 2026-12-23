<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kiosk_machines', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'username'], 'kiosk_machines_tenant_username_idx');
        });
    }

    public function down(): void
    {
        Schema::table('kiosk_machines', function (Blueprint $table): void {
            $table->dropIndex('kiosk_machines_tenant_username_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
