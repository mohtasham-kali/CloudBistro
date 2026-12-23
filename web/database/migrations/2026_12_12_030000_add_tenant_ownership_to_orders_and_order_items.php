<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'user_id'], 'orders_tenant_user_index');
            $table->index(['tenant_id', 'branch_id'], 'orders_tenant_branch_index');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'order_id'], 'order_items_tenant_order_index');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_tenant_order_index');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_tenant_user_index');
            $table->dropIndex('orders_tenant_branch_index');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
