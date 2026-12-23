<?php

namespace App\Services;

use App\Models\GatewayOption;
use App\Models\PaymentGateway;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use RuntimeException;

abstract class PaymentAbstract
{
    public object $gateway;
    public object $paymentGateway;
    public object $paymentGatewayOption;
    public PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    protected function loadTenantGateway(string $slug): bool
    {
        $tenant = app(TenantContext::class)->requireCurrent();
        $gateway = PaymentGateway::query()->where('slug', $slug)->first();
        if (!$gateway) {
            $this->paymentGatewayOption = collect();
            return false;
        }

        $options = TenantGatewayOption::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('gateway_type', 'payment')
            ->where('gateway_id', $gateway->getKey())
            ->get()
            ->keyBy('option');

        $this->paymentGateway = $gateway;
        $this->paymentGatewayOption = $options->map(fn ($option) => $option->value);
        $this->paymentGateway->setAttribute('status', (int) ($options->get($slug . '_status')?->value ?? 0));

        return (int) $this->paymentGateway->status === 5;
    }

    protected function tenantGatewayEnabled(string $slug): bool
    {
        return $this->loadTenantGateway($slug);
    }

    protected function tenantGatewayConfigured(string $slug, array $requiredOptions): bool
    {
        if (!$this->loadTenantGateway($slug)) {
            return false;
        }

        foreach ($requiredOptions as $option) {
            if (blank($this->paymentGatewayOption->get($option))) {
                return false;
            }
        }

        return true;
    }

    abstract public function status();
    abstract public function payment($order, $request);
    abstract public function success($order, $request);
    abstract public function fail($order, $request);
    abstract public function cancel($order, $request);
}
