<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_gateway_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('gateway_type', 32);
            $table->unsignedBigInteger('gateway_id');
            $table->string('option');
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->unique(
                ['tenant_id', 'gateway_type', 'gateway_id', 'option'],
                'tenant_gateway_option_unique'
            );
            $table->index(['tenant_id', 'gateway_type', 'gateway_id'], 'tenant_gateway_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_gateway_options');
    }
};
