<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_payment_references', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('gateway_slug', 64);
            $table->string('transaction_no', 190);
            $table->decimal('amount', 19, 6);
            $table->string('currency_code', 12);
            $table->timestamps();

            $table->unique(
                ['gateway_slug', 'transaction_no'],
                'payment_gateway_reference_unique'
            );
            $table->unique(['tenant_id', 'order_id'], 'tenant_payment_order_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_payment_references');
    }
};
