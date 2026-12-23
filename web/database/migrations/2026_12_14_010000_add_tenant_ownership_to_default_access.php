<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('default_access') || Schema::hasColumn('default_access', 'tenant_id')) {
            return;
        }

        Schema::table('default_access', function (Blueprint $table): void {
            $table->foreignId('tenant_id')
                ->nullable()
                ->after('id')
                ->constrained('tenants')
                ->restrictOnDelete();
            $table->index(['tenant_id', 'user_id', 'name'], 'default_access_tenant_user_name_idx');
        });

        // Preserve ownership of existing preferences before tenant scoping is
        // enabled for DefaultAccess queries.
        DB::table('default_access')
            ->join('users', 'users.id', '=', 'default_access.user_id')
            ->whereNotNull('users.tenant_id')
            ->select(['default_access.id', 'users.tenant_id'])
            ->orderBy('default_access.id')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('default_access')
                        ->where('id', $row->id)
                        ->update(['tenant_id' => $row->tenant_id]);
                }
            });
    }

    public function down(): void
    {
        if (!Schema::hasTable('default_access') || !Schema::hasColumn('default_access', 'tenant_id')) {
            return;
        }

        Schema::table('default_access', function (Blueprint $table): void {
            $table->dropIndex('default_access_tenant_user_name_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
