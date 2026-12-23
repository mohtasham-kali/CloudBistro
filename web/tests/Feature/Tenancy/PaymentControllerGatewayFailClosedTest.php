<?php

namespace Tests\Feature\Tenancy;

use App\Http\Controllers\Frontend\PaymentController;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Services\PaymentManagerService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class PaymentControllerGatewayFailClosedTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    public function test_disabled_gateway_callback_cannot_execute_success_handler(): void
    {
        $tenant = new Tenant();
        $tenant->setAttribute('id', 41);
        app(TenantContext::class)->set($tenant);

        $order = new Order();
        $order->setAttribute('id', 9001);
        $order->setAttribute('tenant_id', 41);

        $paymentGateway = new PaymentGateway();
        $paymentGateway->setAttribute('slug', 'easypaisa');

        $manager = Mockery::mock(PaymentManagerService::class);
        $manager->shouldReceive('gateway')->once()->with('easypaisa')->andReturnSelf();
        $manager->shouldReceive('status')->once()->andReturnFalse();
        $manager->shouldNotReceive('success');

        $controller = new PaymentController($manager);
        $response = $controller->success($paymentGateway, $order, Request::create('/payment/success'));

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('/payment/easypaisa/9001/fail', $response->getTargetUrl());
    }
}
