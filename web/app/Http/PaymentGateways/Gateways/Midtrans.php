<?php

namespace App\Http\PaymentGateways\Gateways;

use App\Services\TenantSettings;


use Exception;
use Midtrans\Snap;
use Midtrans\Config;
use App\Enums\Activity;
use App\Models\Currency;
use Midtrans\Transaction;
use App\Enums\GatewayMode;
use App\Models\PaymentGateway;
use App\Services\PaymentService;
use App\Services\PaymentAbstract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Midtrans extends PaymentAbstract
{

    /**
     * @throws \Exception
     */
    public function __construct()
    {
        $paymentService = new PaymentService();
        parent::__construct($paymentService);
        if ($this->tenantGatewayConfigured('midtrans', ['midtrans_mode', 'midtrans_server_key', 'midtrans_client_key'])) {
            // Options are loaded from the active tenant by PaymentAbstract.
            Config::$serverKey = $this->paymentGatewayOption['midtrans_server_key'];
            Config::$clientKey = $this->paymentGatewayOption['midtrans_client_key'];
            Config::$isProduction = $this->paymentGatewayOption['midtrans_mode'] == GatewayMode::SANDBOX ? false : true;
            Config::$isSanitized = true;
            Config::$is3ds = true;
        }
    }

    public function payment($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {

            $currencyCode = 'IDR';
            $currencyId   = app(TenantSettings::class)->group('site')->get('site_default_currency');
            if (!blank($currencyId)) {
                $currency = Currency::find($currencyId);
                if ($currency) {
                    $currencyCode = $currency->code;
                }
            }

            if (env('DEMO')) {
                $currencyCode = 'IDR';
            }

            if (!in_array($currencyCode, ["IDR", "SGD"])) {
                return redirect()->route('payment.index', [
                    'order'          => $order,
                    'paymentGateway' => 'midtrans'
                ])->with('error', "Currency is not supported . Use IDR or SGD");
            }

            $params = [
                'transaction_details' => [
                    'order_id'     => $order->order_serial_no,
                    'gross_amount' => round($order->total),
                    'currency'     => $currencyCode
                ],
                'customer_details' => [
                    'first_name' => $order->user?->FirstName,
                    'last_name'  => $order->user?->LastName,
                    'email'      => $order->user?->email,
                    'phone'      => $order->user?->phone,
                ],
                'callbacks' => [
                    'finish' => route('payment.success', ['order' => $order, 'paymentGateway' => 'midtrans']),
                    'notification' => route('payment.success', ['order' => $order, 'paymentGateway' => 'midtrans'])
                ],
            ];

            $paymentUrl = Snap::createTransaction($params)->redirect_url;

            if (isset($paymentUrl)) {
                return redirect()->away($paymentUrl);
            } else {
                return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'midtrans'])->with(
                    'error',
                    trans('all.message.something_wrong')
                );
            }
        } catch (Exception $e) {
            Log::info($e->getMessage());
            return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'midtrans'])->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function status(): bool
    {
        return $this->tenantGatewayConfigured('midtrans', ['midtrans_mode', 'midtrans_server_key', 'midtrans_client_key']);
    }

    public function success($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {

            $callbackOrderId = (string) ($request['order_id'] ?? '');
            if (!hash_equals((string) $order->order_serial_no, $callbackOrderId)) {
                throw new \RuntimeException('Midtrans order reference does not match.');
            }

            $transaction = (array) Transaction::status($callbackOrderId);
            $currencyId = app(TenantSettings::class)->group('site')->get('site_default_currency');
            $currency = Currency::find($currencyId);

            if (isset($transaction['status_code'])
                && (string) $transaction['status_code'] === "200"
                && in_array($transaction['transaction_status'] ?? null, ['capture', 'settlement'], true)
                && hash_equals((string) $order->order_serial_no, (string) ($transaction['order_id'] ?? ''))
                && $currency
                && strtoupper((string) ($transaction['currency'] ?? '')) === strtoupper((string) $currency->code)
                && isset($transaction['gross_amount'], $transaction['transaction_id'])) {
                $this->paymentService->verifiedPayment(
                    $order,
                    'midtrans',
                    (string) $transaction['transaction_id'],
                    (string) $transaction['gross_amount'],
                    (string) $transaction['currency']
                );
                return redirect()->route('payment.successful', ['order' => $order])->with(
                    'success',
                    trans('all.message.payment_successful')
                );
            } else {
                return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'midtrans'])->with(
                    'error',
                    trans('all.message.something_wrong')
                );
            }
        } catch (Exception $e) {
            Log::info($e->getMessage());
            DB::rollBack();
            return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'midtrans'])->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function fail($order, $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])->with(
            'error',
            trans('all.message.something_wrong')
        );
    }

    public function cancel($order, $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('home')->with('error', trans('all.message.payment_canceled'));
    }
}