<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_mobile_app_identities', function (Blueprint $table): void {
            $table->string('minimum_version', 40)->nullable()->after('firebase_enabled');
            $table->string('release_channel', 20)->default('stable')->after('minimum_version');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_mobile_app_identities', function (Blueprint $table): void {
            $table->dropColumn(['minimum_version', 'release_channel']);
        });
    }
};
