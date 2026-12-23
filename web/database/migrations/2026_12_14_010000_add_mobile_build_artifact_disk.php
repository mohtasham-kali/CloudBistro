<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_mobile_builds', function (Blueprint $table): void {
            $table->string('artifact_disk', 24)->nullable()->after('artifact_path');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_mobile_builds', function (Blueprint $table): void {
            $table->dropColumn('artifact_disk');
        });
    }
};
