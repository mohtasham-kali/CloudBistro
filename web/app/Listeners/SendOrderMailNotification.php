<?php

namespace App\Listeners;

use App\Services\TenantEventContext;

use App\Events\SendOrderMail;
use App\Services\OrderMailNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderMailNotification
{
    public function handle(SendOrderMail $event)
    {
        try{
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderMailNotificationBuilderService = new OrderMailNotificationBuilder($event->info['order_id'], $event->info['status']);
            $orderMailNotificationBuilderService->send();
            });
        } catch(\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
