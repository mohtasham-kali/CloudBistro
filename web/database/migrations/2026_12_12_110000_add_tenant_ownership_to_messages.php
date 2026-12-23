<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'branch_id', 'user_id'], 'messages_tenant_branch_user_idx');
        });

        Schema::table('message_histories', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->restrictOnDelete();
            $table->index(['tenant_id', 'message_id', 'user_id'], 'message_histories_tenant_message_user_idx');
        });
    }

    public function down(): void
    {
        Schema::table('message_histories', function (Blueprint $table) {
            $table->dropIndex('message_histories_tenant_message_user_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_tenant_branch_user_idx');
            $table->dropConstrainedForeignId('tenant_id');
        });
    }
};
