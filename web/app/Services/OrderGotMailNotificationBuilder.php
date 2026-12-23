<?php

namespace App\Services;

use App\Support\Tenancy\TenantContext;


use App\Enums\Role;
use App\Enums\SwitchBox;
use App\Mail\OrderGotMail;
use App\Models\FrontendOrder;
use App\Models\NotificationAlert;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderGotMailNotificationBuilder
{
    public int $orderId;
    public object $order;

    public function __construct($orderId)
    {
        $this->orderId = $orderId;
        $this->order = FrontendOrder::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->find($orderId);
    }

    public function send()
    {
        if (!blank($this->order)) {
            $emailAllAdmins = User::role(Role::ADMIN)->where('tenant_id', $this->order->tenant_id)->where(['branch_id' => 0])->whereNotNull('email')->get();
            $emailBranchAdmins = User::role(Role::ADMIN)->where('tenant_id', $this->order->tenant_id)->where(['branch_id' => $this->order->branch_id])->whereNotNull('email')->get();
            $emailBranchManagers = User::role(Role::BRANCH_MANAGER)->where('tenant_id', $this->order->tenant_id)->where(['branch_id' => $this->order->branch_id])->whereNotNull('email')->get();

            $i = 0;
            $emailArray = [];
            if (!blank($emailAllAdmins)) {
                foreach ($emailAllAdmins as $emailAllAdmin) {
                    $emailArray[$i] = $emailAllAdmin->email;
                    $i++;
                }
            }

            if (!blank($emailBranchAdmins)) {
                foreach ($emailBranchAdmins as $emailBranchAdmin) {
                    $emailArray[$i] = $emailBranchAdmin->email;
                    $i++;
                }
            }

            if (!blank($emailBranchManagers)) {
                foreach ($emailBranchManagers as $emailBranchManager) {
                    $emailArray[$i] = $emailBranchManager->email;
                    $i++;
                }
            }

            if (count($emailArray) > 0) {
                try {
                    $notificationAlert = NotificationAlert::where(['tenant_id' => $this->order->tenant_id, 'language' => 'admin_and_branch_manager_new_order_message'])->first();
                    if ($notificationAlert && $notificationAlert->mail == SwitchBox::ON) {
                        try {
                            app(TenantMailService::class)->send($emailArray, new OrderGotMail($this->order->order_serial_no, $notificationAlert->mail_message));
                        } catch (Exception $e) {
                            Log::info($e->getMessage());
                        }
                    }
                } catch (Exception $e) {
                    Log::info($e->getMessage());
                }
            }

        }
    }
}
