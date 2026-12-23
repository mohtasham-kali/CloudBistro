<?php

namespace App\Services;

use App\Services\TenantSettings;


use App\Models\SmsGateway;
use Dipokhalder\Settings\Facades\Settings;


class SmsService
{
    public function __construct(private TenantSettings $tenantSettings)
    {
    }

    public string $gateway;

    public function gateway() : string
    {
        $this->gateway = 'twilio';
        $gatewayId     = $this->tenantSettings->group('site')->get('site_default_sms_gateway');
        if ($gatewayId) {
            $gateway       = SmsGateway::find($gatewayId);
            $this->gateway = $gateway->slug;
        }
        return $this->gateway;
    }
}
