<?php

namespace App\Services;

use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use App\Models\GatewayOption;
use App\Models\SocialLogin as LoginProvider;
use App\Models\TenantGatewayOption;
use App\Support\Tenancy\TenantContext;
use Exception;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\Log;

class SocialLoginSetupService
{
    public function __construct(private TenantContext $tenantContext)
    {
    }

    protected array $socialLoginFilter = ['name', 'slug'];

    public function list(PaginateRequest $request)
    {
        try {
            $tenant = $this->tenantContext->requireCurrent();
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'asc';

            $providers = LoginProvider::query()->where(function ($query) use ($requests): void {
                foreach ($requests as $key => $value) {
                    if (in_array($key, $this->socialLoginFilter, true)) {
                        $query->where($key, 'like', '%' . $value . '%');
                    }
                    if ($key === 'excepts') {
                        foreach (explode('|', (string) $value) as $id) {
                            $query->where('id', '!=', $id);
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method($methodValue);

            $items = $providers instanceof AbstractPaginator ? $providers->getCollection() : $providers;
            $items->each(function (LoginProvider $provider) use ($tenant): void {
                $definitions = GatewayOption::query()
                    ->where('model_type', $provider->getMorphClass())
                    ->where('model_id', $provider->getKey())
                    ->get();

                $tenantOptions = TenantGatewayOption::query()
                    ->where('tenant_id', $tenant->getKey())
                    ->where('gateway_type', 'social_login')
                    ->where('gateway_id', $provider->getKey())
                    ->get()
                    ->keyBy('option');

                $definitions->each(function (GatewayOption $definition) use ($tenantOptions): void {
                    $definition->value = $tenantOptions->get($definition->option)?->value;
                });

                $provider->setAttribute('status', $tenantOptions->get('status')?->value ?? 0);
                $provider->setRelation('gatewayOptions', $definitions);
            });

            return $providers;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(array $values): object
    {
        try {
            $tenant = $this->tenantContext->requireCurrent();
            $definitions = GatewayOption::query()
                ->where('model_type', (new LoginProvider())->getMorphClass())
                ->whereIn('option', array_keys($values))
                ->get()
                ->keyBy('option');

            $providerIds = $definitions->pluck('model_id')->unique();
            $statusKeys = array_filter($values, fn ($value, $key) => str_ends_with($key, '_status'), ARRAY_FILTER_USE_BOTH);

            foreach ($statusKeys as $key => $value) {
                $slug = substr($key, 0, -7);
                $provider = LoginProvider::query()->where('slug', $slug)->firstOrFail();
                TenantGatewayOption::query()->updateOrCreate(
                    [
                        'tenant_id' => $tenant->getKey(),
                        'gateway_type' => 'social_login',
                        'gateway_id' => $provider->getKey(),
                        'option' => 'status',
                    ],
                    ['value' => (string) $value]
                );
                unset($values[$key]);
            }

            foreach ($values as $key => $value) {
                $definition = $definitions->get($key);
                if ($definition === null) {
                    throw new Exception('An unrecognized social login option was supplied.');
                }

                TenantGatewayOption::query()->updateOrCreate(
                    [
                        'tenant_id' => $tenant->getKey(),
                        'gateway_type' => 'social_login',
                        'gateway_id' => $definition->model_id,
                        'option' => $key,
                    ],
                    ['value' => $value === null ? null : (string) $value]
                );
            }

            $providerId = $providerIds->first();
            if ($providerId === null && count($statusKeys) === 1) {
                $slug = substr((string) array_key_first($statusKeys), 0, -7);
                $providerId = LoginProvider::query()->where('slug', $slug)->value('id');
            }

            $provider = LoginProvider::query()->findOrFail($providerId);
            $options = GatewayOption::query()
                ->where('model_type', $provider->getMorphClass())
                ->where('model_id', $provider->getKey())
                ->get();
            $tenantOptions = TenantGatewayOption::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('gateway_type', 'social_login')
                ->where('gateway_id', $provider->getKey())
                ->get()
                ->keyBy('option');
            $options->each(function (GatewayOption $definition) use ($tenantOptions): void {
                $definition->value = $tenantOptions->get($definition->option)?->value;
            });
            $provider->setAttribute('status', $tenantOptions->get('status')?->value ?? 0);
            $provider->setRelation('gatewayOptions', $options);

            return $provider;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
