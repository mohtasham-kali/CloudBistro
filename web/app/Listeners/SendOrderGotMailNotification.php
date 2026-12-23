<?php

namespace App\Listeners;

use App\Services\TenantEventContext;


use App\Events\SendOrderGotMail;
use App\Services\OrderGotMailNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderGotMailNotification
{
    public function handle(SendOrderGotMail $event): void
    {
        try{
            app(TenantEventContext::class)->run($event->info['tenant_id'] ?? null, function () use ($event): void {
            $orderMailNotificationBuilderService = new OrderGotMailNotificationBuilder($event->info['order_id']);
            $orderMailNotificationBuilderService->send();
            });
        } catch(\Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
