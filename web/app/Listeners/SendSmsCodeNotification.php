<?php

namespace App\Listeners;

use App\Events\SendSmsCode;
use App\Services\SmsManagerService;
use App\Services\SmsService;
use App\Services\TenantEventContext;
use App\Sms\VerifyCode;
use Exception;
use Illuminate\Support\Facades\Log;

class SendSmsCodeNotification
{
    public function handle(SendSmsCode $event): void
    {
        try {
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
                $smsService = app(SmsService::class);
                $gateway = $smsService->gateway();
                $manager = app(SmsManagerService::class);

                if ($manager->gateway($gateway)->status()) {
                    $verifyCode = new VerifyCode($event->info['token']);
                    $manager->gateway($gateway)->send(
                        $event->info['code'],
                        $event->info['phone'],
                        $verifyCode->build()
                    );
                }
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}
