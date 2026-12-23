<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'status'], 'offers_tenant_status_index');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'code'], 'coupons_tenant_code_index');
        });

        Schema::table('order_coupons', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'user_id', 'coupon_id'], 'order_coupons_tenant_user_coupon_index');
        });
    }

    public function down(): void
    {
        Schema::table('order_coupons', function (Blueprint $table): void {
            $table->dropIndex('order_coupons_tenant_user_coupon_index');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropIndex('coupons_tenant_code_index');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('offers', function (Blueprint $table): void {
            $table->dropIndex('offers_tenant_status_index');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
