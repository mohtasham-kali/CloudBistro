<?php

namespace App\Services;

use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Models\GatewayOption;
use App\Models\PaymentGateway;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\AbstractPaginator;

class PaymentGatewayService
{
    protected array $paymentGatewayFilter = ['name', 'slug'];
    protected array $exceptFilter = ['excepts'];

    public function __construct(private TenantContext $tenantContext)
    {
    }

    public function list(PaginateRequest $request)
    {
        try {
            $tenant = $this->tenantContext->requireCurrent();
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'asc';

            $gateways = PaymentGateway::query()->where(function ($query) use ($requests) {
                foreach ($requests as $key => $value) {
                    if (in_array($key, $this->paymentGatewayFilter, true)) {
                        $query->where($key, 'like', '%' . $value . '%');
                    }
                    if (in_array($key, $this->exceptFilter, true)) {
                        foreach (explode('|', $value) as $id) {
                            $query->where('id', '!=', $id);
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method($methodValue);

            $items = $gateways instanceof AbstractPaginator ? $gateways->getCollection() : $gateways;
            $items->each(function (PaymentGateway $gateway) use ($tenant) {
                $definitions = GatewayOption::query()
                    ->where('model_type', $gateway->getMorphClass())
                    ->where('model_id', $gateway->getKey())
                    ->get();

                $tenantOptions = TenantGatewayOption::query()
                    ->where('tenant_id', $tenant->getKey())
                    ->where('gateway_type', 'payment')
                    ->where('gateway_id', $gateway->getKey())
                    ->get()
                    ->keyBy('option');

                $definitions->each(function (GatewayOption $definition) use ($tenantOptions) {
                    $definition->value = $tenantOptions->get($definition->option)?->value;
                });

                $gateway->setAttribute('status', $tenantOptions->get($gateway->slug . '_status')?->value ?? 0);
                $gateway->setRelation('gatewayOptions', $definitions);
            });

            return $gateways;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update($validationRequests): object
    {
        try {
            $tenant = $this->tenantContext->requireCurrent();
            $definitions = GatewayOption::query()
                ->where('model_type', (new PaymentGateway())->getMorphClass())
                ->whereIn('option', array_keys($validationRequests))
                ->get()
                ->keyBy('option');

            if ($definitions->count() !== count($validationRequests)) {
                throw new Exception('One or more payment gateway options are not recognized.');
            }

            $gatewayIds = $definitions->pluck('model_id')->unique();
            if ($gatewayIds->count() !== 1) {
                throw new Exception('Options must belong to exactly one payment provider.');
            }

            $gatewayId = (int) $gatewayIds->first();
            $gateway = PaymentGateway::findOrFail($gatewayId);

            foreach ($validationRequests as $key => $value) {
                TenantGatewayOption::updateOrCreate(
                    [
                        'tenant_id' => $tenant->getKey(),
                        'gateway_type' => 'payment',
                        'gateway_id' => $gatewayId,
                        'option' => $key,
                    ],
                    ['value' => $value === null ? null : (string) $value]
                );
            }

            $options = GatewayOption::query()
                ->where('model_type', $gateway->getMorphClass())
                ->where('model_id', $gatewayId)
                ->get();
            $tenantOptions = TenantGatewayOption::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('gateway_type', 'payment')
                ->where('gateway_id', $gatewayId)
                ->get()
                ->keyBy('option');

            $options->each(function (GatewayOption $definition) use ($tenantOptions) {
                $definition->value = $tenantOptions->get($definition->option)?->value;
            });

            $gateway->setAttribute('status', $tenantOptions->get($gateway->slug . '_status')?->value ?? 0);
            $gateway->setRelation('gatewayOptions', $options);
            return $gateway;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
