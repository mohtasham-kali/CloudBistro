<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $name): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $name) {
                return true;
            }
        }

        return false;
    }

    private function hasColumnIndex(string $table, string $column): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (in_array($column, $index['columns'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function hasUniqueColumns(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['unique'] ?? false) && ($index['columns'] ?? []) === $columns) {
                return true;
            }
        }

        return false;
    }

    public function up(): void
    {
        if (!Schema::hasColumn('roles', 'tenant_id')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
            });
        }

        if ($this->hasIndex('roles', 'roles_name_guard_name_unique')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropUnique('roles_name_guard_name_unique');
            });
        }

        if (!$this->hasUniqueColumns('roles', ['tenant_id', 'name', 'guard_name'])) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->unique(['tenant_id', 'name', 'guard_name'], 'roles_tenant_name_guard_unique');
            });
        }

        if (!$this->hasColumnIndex('roles', 'tenant_id')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->index('tenant_id', 'roles_tenant_index');
            });
        }

        foreach ([
            'model_has_roles' => 'role_id',
            'model_has_permissions' => 'permission_id',
        ] as $tableName => $afterColumn) {
            if (!Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($afterColumn): void {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after($afterColumn);
                });
            }

            $indexName = $tableName . '_tenant_index';
            if (!$this->hasColumnIndex($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->index('tenant_id', $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        // Remove only the columns/indexes introduced by this migration. On a
        // fresh install, the original Spatie migration already created the
        // tenant columns because teams=true was enabled at migration time.
        foreach ([
            'model_has_permissions',
            'model_has_roles',
        ] as $tableName) {
            $indexName = $tableName . '_tenant_index';
            if ($this->hasIndex($tableName, $indexName)) {
                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('tenant_id');
                });
            }
        }

        if ($this->hasIndex('roles', 'roles_tenant_index')) {
            if ($this->hasIndex('roles', 'roles_tenant_name_guard_unique')) {
                Schema::table('roles', function (Blueprint $table): void {
                    $table->dropUnique('roles_tenant_name_guard_unique');
                });
            }
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropIndex('roles_tenant_index');
                $table->dropColumn('tenant_id');
                $table->unique(['name', 'guard_name']);
            });
        }
    }
};
