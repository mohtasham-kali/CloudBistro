<?php

namespace App\Http\PaymentGateways\Gateways;

use Exception;
use App\Enums\Activity;
use App\Enums\GatewayMode;
use App\Models\PaymentGateway;
use App\Services\PaymentService;
use App\Services\PaymentAbstract;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Zfhassaan\Easypaisa\Easypaisa as EasypaisaClient;

class Easypaisa extends PaymentAbstract
{
    protected string $storeId;
    protected string $apiUrl;
    protected string $hashKey;
    protected string $mode;
    protected ?EasypaisaClient $client = null;

    public function __construct()
    {
        $paymentService = new PaymentService();
        parent::__construct($paymentService);
        $this->loadTenantGateway('easypaisa');
        if ($this->hasTenantCredentials()) {
            // The SDK reads username/password from Laravel config. Populate both
            // environment sections from this tenant so stale values cannot bleed
            // across requests handled by a long-lived application worker.
            $this->apiUrl = 'https://easypaystg.easypaisa.com.pk/tpg/';
            $this->storeId = (string) $this->paymentGatewayOption->get('easypaisa_store_id');
            $this->hashKey = (string) $this->paymentGatewayOption->get('easypaisa_hash_key');
            $this->mode = (string) $this->paymentGatewayOption->get('easypaisa_mode') == (string) GatewayMode::SANDBOX
                ? 'Sandbox'
                : 'Production';

            $username = (string) $this->paymentGatewayOption->get('easypaisa_username');
            $password = (string) $this->paymentGatewayOption->get('easypaisa_password');

            Config::set('easypaisa.mode', $this->mode);
            Config::set('easypaisa.type', 'Hosted');
            Config::set('easypaisa.callback', url('/payment/success/easypaisa'));
            Config::set('easypaisa.hosted', '');

            Config::set('easypaisa.sandbox_url', $this->apiUrl);
            Config::set('easypaisa.sandbox_username', $username);
            Config::set('easypaisa.sandbox_password', $password);
            Config::set('easypaisa.sandbox_storeid', $this->storeId);
            Config::set('easypaisa.sandbox_hashkey', $this->hashKey);

            Config::set('easypaisa.prod_url', $this->apiUrl);
            Config::set('easypaisa.prod_username', $username);
            Config::set('easypaisa.prod_password', $password);
            Config::set('easypaisa.prod_storeid', $this->storeId);
            Config::set('easypaisa.prod_hashkey', $this->hashKey);

            $this->client = new EasypaisaClient([
                'storeId' => $this->storeId,
                'hashKey' => $this->hashKey,
                'api_mode' => $this->mode,
            ]);
        }
    }

    public function payment($order, $request) : \Illuminate\Routing\Redirector|\Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse
    {
        try {
            if (!$this->status() || !$this->client) {
                return redirect()->route('payment.index', [
                    'order' => $order,
                    'paymentGateway' => 'easypaisa',
                ])->with('error', trans('all.message.something_wrong'));
            }

            $orderRefNum = $order->order_serial_no;
            $amount = number_format($order->total * 100);
            $checkoutUrl = $this->client->sendHostedRequest([
                'amount'         => strip_tags($amount),
                'orderRefNum'    => strip_tags($orderRefNum),
                'paymentMethod'  => 'InitialRequest',
                'postBackURL'    => route('payment.success', ['order' => $order, 'paymentGateway' => 'easypaisa']),
                'storeId'        => $this->storeId,
                'timeStamp'      => now()->format('YmdHis'), 
                'mobileAccountNo' => '',
            ]);
            return redirect()->away($checkoutUrl);
        } catch (Exception $e) {
            Log::info('Easypaisa Payment Error: ' . $e->getMessage());
            return redirect()->route('payment.index', [
                'order'          => $order,
                'paymentGateway' => 'easypaisa'
            ])->with('error', trans('all.message.something_wrong'));
        }
    }

    public function status(): bool
    {
        // Fail closed until the provider's server-to-server transaction inquiry
        // and authenticated response contract are implemented and tested.
        return false;
    }

    private function hasTenantCredentials(): bool
    {
        if (!isset($this->paymentGatewayOption)) {
            return false;
        }

        foreach ([
            'easypaisa_store_id',
            'easypaisa_hash_key',
            'easypaisa_username',
            'easypaisa_password',
            'easypaisa_mode',
        ] as $key) {
            if (blank($this->paymentGatewayOption->get($key))) {
                return false;
            }
        }

        return true;
    }

    public function success($order, $request) : \Illuminate\Http\RedirectResponse
    {
        Log::warning('Easypaisa callback rejected because provider transaction verification is not implemented.', [
            'order_id' => $order->getKey(),
            'tenant_id' => $order->tenant_id,
        ]);

        return redirect()->route('payment.fail', [
            'order' => $order,
            'paymentGateway' => 'easypaisa',
        ])->with('error', trans('all.message.something_wrong'));
    }

    public function fail($order, $request) : \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])
            ->with('error', trans('all.message.something_wrong'));
    }

    public function cancel($order, $request) : \Illuminate\Http\RedirectResponse
    {
        return redirect('/checkout/payment')->with('error', trans('all.message.payment_canceled'));
    }
}
