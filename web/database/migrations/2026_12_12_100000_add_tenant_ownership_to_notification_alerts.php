<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_alerts', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->restrictOnDelete();
            $table->unique(['tenant_id', 'language'], 'notification_alerts_tenant_language_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notification_alerts', function (Blueprint $table) {
            $table->dropUnique('notification_alerts_tenant_language_unique');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
