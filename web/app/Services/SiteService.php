<?php

namespace App\Services;

use Exception;
use App\Models\Currency;
use App\Http\Requests\SiteRequest;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;

class SiteService
{
    public function __construct(private TenantSettings $tenantSettings)
    {
    }

    public function list()
    {
        try {
            return $this->tenantSettings->group('site')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(SiteRequest $request)
    {
        try {
            $currency = Currency::findOrFail($request->site_default_currency);
            $this->tenantSettings->group('site')->set(
                $request->validated() + ['site_default_currency_symbol' => $currency->symbol]
            );

            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
