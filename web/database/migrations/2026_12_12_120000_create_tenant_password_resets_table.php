<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_password_resets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('email', 255);
            $table->string('token', 255);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unique(['tenant_id', 'email'], 'tenant_password_reset_unique');
            $table->index(['tenant_id', 'email', 'token'], 'tenant_password_reset_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_password_resets');
    }
};
