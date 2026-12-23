<?php

namespace App\Listeners;

use App\Events\SendEmailVerification;
use App\Mail\VerifyEmail;
use App\Services\TenantEventContext;
use App\Services\TenantMailService;
use Exception;
use Illuminate\Support\Facades\Log;

class SendEmailVerificationNotification
{
    public function handle(SendEmailVerification $event): void
    {
        try {
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
                app(TenantMailService::class)->send(
                    $event->info['email'],
                    new VerifyEmail($event->info['pin'])
                );
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}
