<?php

namespace App\Listeners;

use App\Services\TenantEventContext;


use App\Events\SendOrderGotPush;
use App\Services\OrderGotPushNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderGotPushNotification
{
    public function handle(SendOrderGotPush $event)
    {
        try{
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderPushNotificationBuilderService = new OrderGotPushNotificationBuilder($event->info['order_id']);
            $orderPushNotificationBuilderService->send();
            });
        } catch(\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
