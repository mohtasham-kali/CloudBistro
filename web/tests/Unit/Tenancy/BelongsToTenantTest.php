<?php

namespace Tests\Unit\Tenancy;

use App\Models\Address;
use App\Models\AiAgent;
use App\Models\Analytic;
use App\Models\AnalyticSection;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderCoupon;
use App\Models\Transaction;
use App\Models\CapturePaymentNotification;
use App\Models\AiChatHistory;
use App\Models\Notification;
use App\Models\NotificationAlert;
use App\Models\Message;
use App\Models\MessageHistory;
use App\Models\PushNotification;
use App\Models\DefaultAccess;
use App\Models\Translation;
use App\Models\MenuSection;
use App\Models\MenuTemplate;
use App\Models\Tenant;
use App\Models\TenantGatewayOption;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BelongsToTenantTest extends TestCase
{
    use RefreshDatabase;
    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_core_restaurant_queries_are_scoped_to_the_active_tenant(): void
    {
        $tenant = new Tenant([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenant->id = 41;

        app(TenantContext::class)->set($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId(41);

        $this->assertSame('tenant_id', config('permission.column_names.team_foreign_key'));
        $this->assertSame(41, app(PermissionRegistrar::class)->getPermissionsTeamId());

        foreach ([User::class, Order::class, Address::class, OrderAddress::class, OrderCoupon::class, Transaction::class, CapturePaymentNotification::class, AiAgent::class, AiChatHistory::class, Notification::class, NotificationAlert::class, Message::class, MessageHistory::class, PushNotification::class, DefaultAccess::class, Translation::class, MenuSection::class, MenuTemplate::class, Analytic::class, AnalyticSection::class, TenantGatewayOption::class] as $modelClass) {
            $query = $modelClass::query();
            $sql = strtolower($query->toSql());

            $this->assertStringContainsString('tenant_id', $sql, $modelClass . ' must include tenant ownership');
            $this->assertContains(41, $query->getBindings(), $modelClass . ' must bind the active tenant ID');
        }
    }


    public function test_same_customer_identity_can_exist_independently_in_two_tenants(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Restaurant B',
            'slug' => 'restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        app(TenantContext::class)->set($tenantA);
        $userA = User::create([
            'name' => 'Shared Customer',
            'username' => 'shared-customer',
            'email' => 'same@example.test',
            'phone' => '+923001234567',
            'password' => 'password',
        ]);

        app(TenantContext::class)->clear();
        app(TenantContext::class)->set($tenantB);
        $userB = User::create([
            'name' => 'Shared Customer',
            'username' => 'shared-customer',
            'email' => 'same@example.test',
            'phone' => '+923001234567',
            'password' => 'password',
        ]);

        $this->assertNotSame($userA->getKey(), $userB->getKey());
        $this->assertSame($tenantA->getKey(), (int) $userA->tenant_id);
        $this->assertSame($tenantB->getKey(), (int) $userB->tenant_id);
        $this->assertSame(1, User::query()->where('email', 'same@example.test')->count());
    }

    public function test_tenant_owned_records_cannot_be_created_without_context(): void
    {
        $user = new User([
            'name' => 'No Tenant',
            'username' => 'no-tenant',
            'email' => 'no-tenant@example.test',
            'password' => 'password',
        ]);

        $this->expectException(LogicException::class);
        $user->save();
    }

    public function test_loaded_record_cannot_be_updated_after_tenant_context_is_cleared(): void
    {
        $tenant = Tenant::create([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        app(TenantContext::class)->set($tenant);

        $user = User::create([
            'name' => 'Tenant User',
            'username' => 'tenant-user',
            'email' => 'tenant-user@example.test',
            'password' => 'password',
        ]);

        app(TenantContext::class)->clear();
        $user->name = 'Unauthorized Update';

        $this->expectException(LogicException::class);
        $user->save();
    }

    public function test_loaded_record_cannot_be_deleted_under_another_tenant(): void
    {
        $tenantA = Tenant::create([
            'name' => 'Restaurant A',
            'slug' => 'restaurant-a',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantB = Tenant::create([
            'name' => 'Restaurant B',
            'slug' => 'restaurant-b',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        app(TenantContext::class)->set($tenantA);

        $user = User::create([
            'name' => 'Tenant User',
            'username' => 'tenant-user',
            'email' => 'tenant-user@example.test',
            'password' => 'password',
        ]);

        app(TenantContext::class)->clear();
        app(TenantContext::class)->set($tenantB);

        $this->expectException(LogicException::class);
        $user->delete();
    }

    public function test_tenant_context_does_not_leak_between_requests(): void
    {
        $context = app(TenantContext::class);
        $tenant = new Tenant(['name' => 'Restaurant A', 'slug' => 'restaurant-a', 'status' => Tenant::STATUS_ACTIVE]);
        $tenant->id = 41;

        $context->set($tenant);
        $context->clear();

        $this->assertNull($context->current());
        $sql = strtolower(User::query()->toSql());
        $this->assertStringContainsString('1 = 0', $sql, 'Tenant-owned queries must return no rows without an active tenant.');
    }
}
