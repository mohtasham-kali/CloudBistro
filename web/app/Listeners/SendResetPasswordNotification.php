<?php

namespace App\Listeners;

use App\Events\SendResetPassword;
use App\Mail\ResetPassword;
use App\Services\TenantEventContext;
use App\Services\TenantMailService;
use Exception;
use Illuminate\Support\Facades\Log;

class SendResetPasswordNotification
{
    public function handle(SendResetPassword $event): void
    {
        try {
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
                app(TenantMailService::class)->send(
                    $event->info['email'],
                    new ResetPassword($event->info['pin'])
                );
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}
