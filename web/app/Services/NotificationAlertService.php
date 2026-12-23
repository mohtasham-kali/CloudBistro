<?php

namespace App\Services;

use App\Support\Tenancy\TenantContext;


use Exception;
use Illuminate\Http\Request;
use App\Models\NotificationAlert;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;

class NotificationAlertService
{
    /**
     * @throws Exception
     */
    public function list() : \Illuminate\Database\Eloquent\Collection
    {
        try {
            return NotificationAlert::where('tenant_id', app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(Request $request) : \Illuminate\Database\Eloquent\Collection
    {
        try {
            $type        = $request->type;
            $numberArray = [];
            $typeArray   = [];
            $tenantId    = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id;
            $tenantAlertIds = NotificationAlert::where('tenant_id', $tenantId)->orderBy('id')->pluck('id')->all();
            foreach ($tenantAlertIds as $number) {
                array_push($numberArray, $number);
                array_push($typeArray, $type . $number);
            }

            $data         = $request->only($numberArray);
            $option_Value = $request->only($typeArray);

            $id      = [];
            $message = [];
            $option  = [];

            foreach ($data as $key => $msg) {
                array_push($id, $key);
                array_push($message, $msg);
            }

            foreach ($option_Value as $value) {
                array_push($option, $value);
            }

            $notificationAlerts = [
                'id'      => $id,
                'message' => $message,
                'option'  => $option
            ];
            foreach ($notificationAlerts['id'] as $key => $notificationAlert) {
                NotificationAlert::where('tenant_id', $tenantId)->where('id', $notificationAlert)->update([
                    $type . '_message' => $notificationAlerts['message'][$key],
                    $type              => $notificationAlerts['option'][$key],
                ]);
            }
            return $this->list();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
