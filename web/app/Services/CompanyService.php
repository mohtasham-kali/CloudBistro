<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\CompanyRequest;
use App\Libraries\QueryExceptionLibrary;

class CompanyService
{
    public function __construct(private TenantSettings $tenantSettings)
    {
    }

    public function list()
    {
        try {
            return $this->tenantSettings->group('company')->all();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(CompanyRequest $request)
    {
        try {
            $this->tenantSettings->group('company')->set($request->validated());
            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
