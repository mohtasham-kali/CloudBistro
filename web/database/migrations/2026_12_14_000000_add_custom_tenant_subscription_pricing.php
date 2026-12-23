<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table): void {
            $table->decimal('price_snapshot', 12, 2)->nullable()->after('package_name_snapshot');
            $table->char('currency_snapshot', 3)->nullable()->after('price_snapshot');
            $table->boolean('is_custom_assignment')->default(false)->after('currency_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['price_snapshot', 'currency_snapshot', 'is_custom_assignment']);
        });
    }
};
