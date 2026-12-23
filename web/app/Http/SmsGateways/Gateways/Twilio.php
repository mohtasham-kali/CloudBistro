<?php

namespace App\Http\SmsGateways\Gateways;


use App\Enums\Activity;
use App\Models\SmsGateway;
use App\Services\SmsAbstract;
use Exception;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client as TwilioClient;

class Twilio extends SmsAbstract
{

    public $from;

    /**
     * @throws \Twilio\Exceptions\ConfigurationException
     */
    public function __construct()
    {
        parent::__construct();

        $this->loadTenantSmsGateway('twilio');
        if ($this->tenantSmsGatewayEnabled('twilio')) {
            
            $this->from             = $this->smsGatewayOption->get('twilio_from', '');
            $this->smsGateway       = new TwilioClient(
                $this->smsGatewayOption->get('twilio_account_sid', ''),
                $this->smsGatewayOption->get('twilio_auth_token', '')
            );
        }
    }

    public function status(): bool
    {
        return $this->tenantSmsGatewayEnabled('twilio');
    }

    public function send($code, $phone, $message)
    {
        try {
            $this->smsGateway->messages->create($code . $phone, [
                'from' => $this->from,
                'body' => $message
            ]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}