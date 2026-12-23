<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('feature_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->char('currency', 3)->default('PKR');
            $table->string('billing_period', 20)->default('monthly');
            $table->unsignedSmallInteger('grace_period_days')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_features', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('feature_package_id')->constrained('feature_packages')->cascadeOnDelete();
            $table->string('feature_key', 100);
            $table->string('label', 150);
            $table->boolean('is_enabled')->default(true);
            $table->json('limits')->nullable();
            $table->timestamps();
            $table->unique(['feature_package_id', 'feature_key']);
        });

        Schema::create('tenant_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('feature_package_id')->constrained('feature_packages')->restrictOnDelete();
            $table->json('feature_snapshot')->nullable();
            $table->string('package_name_snapshot', 120)->nullable();
            $table->string('billing_period_snapshot', 20)->nullable();
            $table->unsignedSmallInteger('grace_period_days_snapshot')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable()->index();
            $table->timestamp('grace_ends_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->foreignId('previous_subscription_id')->nullable()->constrained('tenant_subscriptions')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'ends_at']);
        });

        // Preserve the already-running restaurant during rollout. Existing active tenants
        // receive an unmetered legacy entitlement until an operator migrates them to a package.
        $legacyId = DB::table('feature_packages')->insertGetId([
            'name' => 'Legacy / Existing', 'slug' => 'legacy-existing',
            'description' => 'Compatibility plan for tenants active before subscription billing.',
            'price' => 0, 'currency' => 'PKR', 'billing_period' => 'monthly',
            'grace_period_days' => 0, 'is_active' => false, 'sort_order' => 999,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $legacySnapshot = [];
        foreach (['branches' => 'Branches', 'pos' => 'Point of sale', 'online_orders' => 'Online orders',
            'delivery' => 'Delivery management', 'kiosk' => 'Kiosk', 'analytics' => 'Analytics',
            'ai_tools' => 'AI tools', 'custom_domain' => 'Custom domain'] as $key => $label) {
            $legacySnapshot[$key] = ['enabled' => true, 'limits' => null];
            DB::table('package_features')->insert([
                'feature_package_id' => $legacyId, 'feature_key' => $key, 'label' => $label,
                'is_enabled' => true, 'limits' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (DB::table('tenants')->where('status', 'active')->get() as $tenant) {
            $subscriptionId = DB::table('tenant_subscriptions')->insertGetId([
                'tenant_id' => $tenant->id, 'feature_package_id' => $legacyId, 'feature_snapshot' => json_encode($legacySnapshot), 'status' => 'active',
                'starts_at' => now(), 'ends_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('tenants')->where('id', $tenant->id)->update([
                'assigned_plan_name' => 'Legacy / Existing', 'subscription_status' => 'active',
                'subscription_ends_at' => null,
            ]);
        }

        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('tenant_subscription_id')->constrained('tenant_subscriptions')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_channel', 32);
            $table->string('transaction_reference', 120);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->timestamp('paid_at');
            $table->string('proof_disk', 32)->default('local');
            $table->string('proof_path', 500);
            $table->string('status', 24)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->unique(['payment_channel', 'transaction_reference'], 'subscription_payment_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('tenant_subscriptions');
        Schema::dropIfExists('package_features');
        Schema::dropIfExists('feature_packages');
    }
};