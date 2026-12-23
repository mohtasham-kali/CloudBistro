<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('login_pin_hash', 255)->nullable()->after('password');
            $table->char('login_pin_lookup', 64)->nullable();
            $table->unique(['tenant_id', 'login_pin_lookup'], 'users_tenant_pin_lookup_unique');
            $table->unsignedTinyInteger('login_pin_failed_attempts')->default(0);
            $table->timestamp('login_pin_locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_tenant_pin_lookup_unique');
            $table->dropColumn(['login_pin_hash', 'login_pin_lookup', 'login_pin_failed_attempts', 'login_pin_locked_until']);
        });
    }
};
