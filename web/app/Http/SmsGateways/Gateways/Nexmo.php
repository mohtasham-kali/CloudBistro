<?php

namespace App\Http\SmsGateways\Gateways;


use Exception;
use Vonage\Client;
use App\Enums\Activity;
use App\Models\SmsGateway;
use Vonage\SMS\Message\SMS;
use App\Services\SmsAbstract;
use Illuminate\Support\Facades\Log;
use Vonage\Client\Credentials\Basic;


class Nexmo extends SmsAbstract
{
    public object $basic;

    public function __construct()
    {
        parent::__construct();
        $this->loadTenantSmsGateway('nexmo');
        if ($this->tenantSmsGatewayEnabled('nexmo')) {
            
            $this->basic    = new Basic($this->smsGatewayOption->get('nexmo_key', ''), $this->smsGatewayOption->get('nexmo_secret', ''));
            $this->gateway  = new Client($this->basic);
        }
    }

    public function status(): bool
    {
        return $this->tenantSmsGatewayEnabled('nexmo');
    }

    public function send($code, $phone, $message): void
    {
        try {
            $this->gateway->sms()->send(new SMS($code . $phone, env('APP_NAME'), $message));
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}
