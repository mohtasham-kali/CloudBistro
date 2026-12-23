<?php

namespace App\Services;


use Exception;
use App\Models\Currency;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\CurrencyRequest;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;

class CurrencyService
{
    protected $currencyFilter = [
        'name',
        'symbol',
        'code',
        'is_cryptocurrency',
        'exchange_rate'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return Currency::where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->currencyFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function store(CurrencyRequest $request)
    {
        $this->assertPlatformManagement();
        try {
            return Currency::create($request->validated());
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(CurrencyRequest $request, Currency $currency)
    {
        $this->assertPlatformManagement();
        try {
            return tap($currency)->update($request->validated());
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Currency $currency): void
    {
        $this->assertPlatformManagement();
        try {
            $isTenantDefaultCurrency = Tenant::query()->get()->contains(
                fn (Tenant $tenant): bool => (int) settings()->for($tenant)->group('site')->get('site_default_currency') === (int) $currency->getKey()
            );

            if ($isTenantDefaultCurrency) {
                throw new Exception("Currency is assigned as a tenant default and cannot be deleted.", 422);
            }

            $currency->delete();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
    private function assertPlatformManagement(): void
    {
        $administrator = Auth::guard('platform_admin')->user();

        if (app(TenantContext::class)->current() !== null
            || !$administrator
            || !$administrator->is_active
            || $administrator->role !== 'super_admin') {
            throw new AuthorizationException('Currency catalogue changes are restricted to active Super Admins.');
        }
    }
}

