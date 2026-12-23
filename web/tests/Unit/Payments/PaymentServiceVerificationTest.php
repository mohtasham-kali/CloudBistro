<?php

namespace Tests\Unit\Payments;

use App\Services\PaymentService;
use LogicException;
use ReflectionMethod;
use RuntimeException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentServiceVerificationTest extends TestCase
{
    use RefreshDatabase;


    public function test_payment_reference_is_globally_unique_per_gateway_and_order_is_tenant_scoped(): void
    {
        $indexes = collect(Schema::getIndexes('tenant_payment_references'))
            ->keyBy('name');

        $this->assertTrue($indexes->get('payment_gateway_reference_unique')['unique'] ?? false);
        $this->assertTrue($indexes->get('tenant_payment_order_unique')['unique'] ?? false);
    }

    public function test_legacy_payment_entry_point_rejects_unverified_amount_and_currency(): void
    {
        $this->expectException(RuntimeException::class);

        (new PaymentService())->payment(new \stdClass(), 'unverified-gateway', 'browser-reference');
    }

    public function test_verified_payment_requires_an_active_tenant_context(): void
    {
        $order = (object) [
            'tenant_id' => 41,
            'getKey' => fn () => 100,
        ];

        $this->expectException(LogicException::class);

        (new PaymentService())->verifiedPayment($order, 'gateway', 'reference', '10.00', 'USD');
    }

    public function test_money_normalization_compares_decimal_strings_without_float_rounding(): void
    {
        $service = new PaymentService();
        $method = new ReflectionMethod($service, 'normalizeMoney');

        $this->assertSame('1000000000000.010000', $method->invoke($service, '1000000000000.010000'));
        $this->assertSame('0.000000', $method->invoke($service, '0.000000'));
        $this->assertSame('12.300000', $method->invoke($service, '00012.3000'));
    }

    public function test_money_normalization_rejects_more_than_six_nonzero_decimal_places(): void
    {
        $service = new PaymentService();
        $method = new ReflectionMethod($service, 'normalizeMoney');

        $this->expectException(RuntimeException::class);
        $method->invoke($service, '12.1234567');
    }

    public function test_money_normalization_rejects_non_numeric_provider_values(): void
    {
        $service = new PaymentService();
        $method = new ReflectionMethod($service, 'normalizeMoney');

        $this->expectException(RuntimeException::class);
        $method->invoke($service, 'paid');
    }
}
