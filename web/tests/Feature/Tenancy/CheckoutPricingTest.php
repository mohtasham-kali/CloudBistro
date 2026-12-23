<?php

namespace Tests\Feature\Tenancy;

use App\Enums\OrderType;
use App\Enums\Status;
use App\Models\Tenant;
use App\Services\OrderService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

class CheckoutPricingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }



    public function test_addon_variations_are_rebuilt_from_the_parent_item_configuration(): void
    {
        $tenant = Tenant::create([
            'name' => 'Addon Restaurant',
            'slug' => 'addon-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        app(TenantContext::class)->set($tenant);

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Meals',
            'slug' => 'addon-meals',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $parentItemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'item_category_id' => $categoryId,
            'name' => 'Pizza',
            'slug' => 'pizza',
            'price' => '10.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $addonItemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'item_category_id' => $categoryId,
            'name' => 'Cheese Addon',
            'slug' => 'cheese-addon',
            'price' => '5.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $attributeId = DB::table('item_attributes')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Size',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $variationId = DB::table('item_variations')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'item_id' => $addonItemId,
            'item_attribute_id' => $attributeId,
            'name' => 'Extra',
            'price' => '2.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('item_addons')->insert([
            'tenant_id' => $tenant->getKey(),
            'item_id' => $parentItemId,
            'addon_item_id' => $addonItemId,
            'addon_item_variation' => json_encode([$variationId]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $requestItems = [
            (object) [
                'item_id' => $parentItemId,
                'quantity' => 1,
                'branch_id' => 0,
                'item_variations' => [],
                'item_extras' => [],
            ],
            (object) [
                'item_id' => $addonItemId,
                'quantity' => 2,
                'branch_id' => 0,
                'item_variation_total' => 999,
                'item_extra_total' => 0,
                'item_variations' => [],
                'item_extras' => [],
                'addon_parent_item_id' => $parentItemId,
            ],
        ];

        $service = new OrderService();
        $method = new ReflectionMethod($service, 'calculateTenantCheckout');
        $pricing = $method->invoke($service, $requestItems, 0, OrderType::TAKEAWAY, null, 1, null);

        $this->assertSame(24.0, $pricing['subtotal']);
        $this->assertSame(2.0, $pricing['items'][1]['item_variation_total']);
        $this->assertSame(14.0, $pricing['items'][1]['total_price']);
        $this->assertSame($variationId, json_decode($pricing['items'][1]['item_variations'], true)[0]['id']);
    }

    public function test_checkout_rejects_an_item_owned_by_another_tenant(): void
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

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'name' => 'Meals',
            'slug' => 'restaurant-b-meals',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $itemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenantB->getKey(),
            'item_category_id' => $categoryId,
            'tax_id' => null,
            'name' => 'Restaurant B Burger',
            'slug' => 'restaurant-b-burger',
            'price' => '10.000000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantContext::class)->set($tenantA);
        $service = new OrderService();
        $method = new ReflectionMethod($service, 'calculateTenantCheckout');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $method->invoke($service, [(object) [
            'item_id' => $itemId,
            'quantity' => 1,
            'branch_id' => 0,
            'item_variations' => [],
            'item_extras' => [],
        ]], 0, OrderType::TAKEAWAY, null, 1, null);
    }

    public function test_customer_checkout_uses_database_price_instead_of_client_supplied_totals(): void
    {
        $tenant = Tenant::create([
            'name' => 'Checkout Restaurant',
            'slug' => 'checkout-restaurant',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        app(TenantContext::class)->set($tenant);

        $categoryId = DB::table('item_categories')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'name' => 'Meals',
            'slug' => 'meals',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $itemId = DB::table('items')->insertGetId([
            'tenant_id' => $tenant->getKey(),
            'item_category_id' => $categoryId,
            'tax_id' => null,
            'name' => 'Burger',
            'slug' => 'burger',
            'price' => '10.500000',
            'status' => Status::ACTIVE,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $requestItems = [(object) [
            'item_id' => $itemId,
            'quantity' => 2,
            'branch_id' => 0,
            'item_price' => 0.01,
            'discount' => 999,
            'total_price' => 0.02,
            'item_variations' => [],
            'item_extras' => [],
            'instruction' => 'No onions',
        ]];

        $service = new OrderService();
        $method = new ReflectionMethod($service, 'calculateTenantCheckout');
        $pricing = $method->invoke($service, $requestItems, 0, OrderType::TAKEAWAY, null, 1, null);

        $this->assertSame(21.0, $pricing['subtotal']);
        $this->assertSame(21.0, $pricing['total']);
        $this->assertSame(10.5, $pricing['items'][0]['price']);
        $this->assertSame(21.0, $pricing['items'][0]['total_price']);
        $this->assertSame(0.0, $pricing['items'][0]['discount']);
    }
}
