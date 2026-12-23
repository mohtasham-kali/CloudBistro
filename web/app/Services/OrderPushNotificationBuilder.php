<?php

namespace App\Services;

use App\Support\Tenancy\TenantContext;


use App\Enums\OrderStatus;
use App\Enums\SwitchBox;
use App\Models\FrontendOrder;
use App\Models\NotificationAlert;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;

class OrderPushNotificationBuilder
{
    public int $orderId;
    public mixed $status;
    public object $order;

    public function __construct($orderId, $status)
    {
        $this->orderId = $orderId;
        $this->status  = $status;
        $this->order   = FrontendOrder::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->find($orderId);
    }

    public function send(): void
    {
        if (!blank($this->order)) {
            $user = User::where('tenant_id', $this->order->tenant_id)->find($this->order->user_id);
            if (!blank($user)) {
                if (!blank($user->web_token) || !blank($user->device_token)) {
                    $fcmTokenArray = [];
                    if (!blank($user->web_token)) {
                        $fcmTokenArray[] = $user->web_token;
                    }
                    if (!blank($user->device_token)) {
                        $fcmTokenArray[] = $user->device_token;
                    }
                    $this->message($fcmTokenArray, $this->status, $this->orderId);
                }
            }
        }
    }

    private function message($fcmTokenArray, $status, $orderId): void
    {
        if ($status == OrderStatus::PENDING) {
            $this->pending($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::ACCEPT) {
            $this->confirmation($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::PREPARING) {
            $this->preparing($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::PREPARED) {
            $this->prepared($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::OUT_FOR_DELIVERY) {
            $this->outForDelivery($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::DELIVERED) {
            $this->delivered($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::CANCELED) {
            $this->canceled($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::REJECTED) {
            $this->rejected($fcmTokenArray, $orderId);
        } elseif ($status == OrderStatus::RETURNED) {
            $this->returned($fcmTokenArray, $orderId);
        }
    }

    private function notification($fcmTokenArray, $orderId, $message): void
    {
        try {
            $pushNotification = (object)[
                'title'       => 'Order Notification',
                'description' => $message,
                'order_id'    => $orderId
            ];
            $firebase         = app(FirebaseService::class);
            $firebase->sendNotification($pushNotification, $fcmTokenArray, "Order Notification");
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    private function pending($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_pending_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function confirmation($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_confirmation_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function preparing($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_preparing_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function prepared($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_prepared_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function outForDelivery($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_out_for_delivery_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function delivered($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_delivered_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function canceled($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_canceled_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function rejected($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_rejected_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }

    private function returned($fcmTokenArray, $orderId): void
    {
        $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'order_returned_message'])->first();
        if ($notificationAlert && $notificationAlert->push_notification == SwitchBox::ON) {
            $this->notification($fcmTokenArray, $orderId, $notificationAlert->push_notification_message);
        }
    }
}
