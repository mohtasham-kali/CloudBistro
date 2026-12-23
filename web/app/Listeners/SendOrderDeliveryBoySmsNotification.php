<?php

namespace App\Listeners;

use App\Services\TenantEventContext;

use App\Events\SendOrderDeliveryBoySms;
use App\Services\OrderDeliveryBoySmsNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderDeliveryBoySmsNotification
{
    public function handle(SendOrderDeliveryBoySms $event)
    {
        try{
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderDeliveryBoySmsNotificationBuilderService = new OrderDeliveryBoySmsNotificationBuilder($event->info['order_id'], $event->info['status']);
            $orderDeliveryBoySmsNotificationBuilderService->send();
            });
        } catch(\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
