<?php

namespace App\Listeners;

use App\Services\TenantEventContext;


use App\Events\SendOrderDeliveryBoyPush;
use App\Services\OrderDeliveryBoyPushNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderDeliveryBoyPushNotification
{
    public function handle(SendOrderDeliveryBoyPush $event)
    {
        try {
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderDeliveryBoyPushNotificationBuilderService = new OrderDeliveryBoyPushNotificationBuilder(
                $event->info['order_id'], $event->info['status']
            );
            $orderDeliveryBoyPushNotificationBuilderService->send();
            });
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
