<?php

namespace App\Listeners;

use App\Services\TenantEventContext;

use App\Events\SendOrderSms;
use App\Services\OrderSmsNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderSmsNotification
{
    public function handle(SendOrderSms $event)
    {
        try{
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderSmsNotificationBuilderService = new OrderSmsNotificationBuilder($event->info['order_id'], $event->info['status']);
            $orderSmsNotificationBuilderService->send();
            });
        } catch(\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
