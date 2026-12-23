<?php

namespace App\Services;

use App\Enums\Activity;
use App\Models\GatewayOption;
use App\Models\SmsGateway;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;

abstract class SmsAbstract
{
    public object $gateway;
    public object $smsGateway;
    public Collection $smsGatewayOption;
    protected ?SmsGateway $tenantSmsDefinition = null;
    protected string $tenantSmsSlug = '';

    public function __construct()
    {
        $this->smsGatewayOption = collect();
    }

    protected function loadTenantSmsGateway(string $slug): void
    {
        $tenant = app(TenantContext::class)->requireCurrent();
        $this->tenantSmsSlug = $slug;
        $this->tenantSmsDefinition = SmsGateway::query()->where('slug', $slug)->first();

        if (!$this->tenantSmsDefinition) {
            $this->smsGatewayOption = collect();
            return;
        }

        $definitions = GatewayOption::query()
            ->where('model_type', $this->tenantSmsDefinition->getMorphClass())
            ->where('model_id', $this->tenantSmsDefinition->getKey())
            ->get()
            ->keyBy('option');

        $tenantOptions = TenantGatewayOption::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('gateway_type', 'sms')
            ->where('gateway_id', $this->tenantSmsDefinition->getKey())
            ->get()
            ->keyBy('option');

        $this->smsGatewayOption = $definitions->mapWithKeys(function (GatewayOption $definition) use ($tenantOptions) {
            return [$definition->option => $tenantOptions->get($definition->option)?->value ];
        });
        $this->smsGateway = $this->tenantSmsDefinition;
    }

    protected function tenantSmsGatewayEnabled(string $slug): bool
    {
        if ($slug !== $this->tenantSmsSlug || !$this->tenantSmsDefinition) {
            return false;
        }

        if ((string) $this->smsGatewayOption->get($slug . '_status', Activity::DISABLE) !== (string) Activity::ENABLE) {
            return false;
        }

        foreach ($this->smsGatewayOption as $option => $value) {
            if ($option === $slug . '_status') {
                continue;
            }
            if ($value === null || trim((string) $value) === '') {
                return false;
            }
        }

        return true;
    }

    abstract public function status();

    abstract public function send($code, $phone, $message);
}
