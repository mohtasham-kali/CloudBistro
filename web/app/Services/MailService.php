<?php

namespace App\Services;

use Exception;
use App\Http\Requests\MailRequest;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;

class MailService
{
    public function __construct(private TenantMailService $tenantMail)
    {
    }

    public function list()
    {
        try {
            return $this->tenantMail->settings();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function update(MailRequest $request)
    {
        try {
            $this->tenantMail->update($request->validated());
            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
