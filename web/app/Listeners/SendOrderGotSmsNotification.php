<?php

namespace App\Listeners;

use App\Services\TenantEventContext;


use App\Events\SendOrderGotSms;
use App\Services\OrderGotSmsNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderGotSmsNotification
{
    public function handle(SendOrderGotSms $event): void
    {
        try {
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderGotSmsNotificationBuilderService = new OrderGotSmsNotificationBuilder($event->info['order_id']);
            $orderGotSmsNotificationBuilderService->send();
            });
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
