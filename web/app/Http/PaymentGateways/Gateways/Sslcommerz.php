<?php

namespace App\Http\PaymentGateways\Gateways;

use App\Enums\GatewayMode;
use App\Models\Currency;
use App\Services\PaymentAbstract;
use App\Services\PaymentService;
use App\Services\TenantSettings;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class Sslcommerz extends PaymentAbstract
{
    private Client $http;

    public function __construct()
    {
        parent::__construct(new PaymentService());
        $this->loadTenantGateway('sslcommerz');
        $this->http = new Client([
            'timeout' => 20,
            'connect_timeout' => 8,
            'verify' => true,
            'http_errors' => false,
        ]);
    }

    public function payment($order, $request): RedirectResponse
    {
        try {
            if (!$this->status()) {
                throw new \RuntimeException('SSLCOMMERZ is not configured for this restaurant.');
            }

            $currencyId = app(TenantSettings::class)->group('site')->get('site_default_currency');
            $currency = Currency::find($currencyId);
            if (!$currency || blank($currency->code)) {
                throw new \RuntimeException('The restaurant currency is not configured.');
            }

            $sandbox = (string) $this->paymentGatewayOption['sslcommerz_mode'] === (string) GatewayMode::SANDBOX;
            $baseUrl = $sandbox
                ? 'https://sandbox.sslcommerz.com'
                : 'https://securepay.sslcommerz.com';
            $tranId = 'CB-' . $order->tenant_id . '-' . $order->getKey();

            $response = $this->http->post($baseUrl . '/gwprocess/v4/api.php', [
                'form_params' => [
                    'store_id' => $this->paymentGatewayOption['sslcommerz_store_id'],
                    'store_passwd' => $this->paymentGatewayOption['sslcommerz_store_password'],
                    'total_amount' => number_format((float) $order->total, 2, '.', ''),
                    'currency' => strtoupper($currency->code),
                    'tran_id' => $tranId,
                    'shipping_method' => 'NO',
                    'cus_name' => $order->user?->name ?? 'Customer',
                    'cus_email' => $order->user?->email ?? '',
                    'cus_add1' => is_string($order->address) ? $order->address : '',
                    'cus_city' => '',
                    'cus_state' => '',
                    'cus_postcode' => '',
                    'cus_country' => '',
                    'cus_phone' => $order->user?->phone ?? '',
                    'product_name' => $order->order_serial_no,
                    'product_category' => 'Food',
                    'product_profile' => 'general',
                    'product_amount' => number_format((float) $order->subtotal, 2, '.', ''),
                    'discount_amount' => number_format((float) $order->discount, 2, '.', ''),
                    'convenience_fee' => number_format((float) $order->delivery_charge, 2, '.', ''),
                    'success_url' => route('payment.success', ['order' => $order, 'paymentGateway' => 'sslcommerz']),
                    'fail_url' => route('payment.fail', ['order' => $order, 'paymentGateway' => 'sslcommerz']),
                    'cancel_url' => route('payment.cancel', ['order' => $order, 'paymentGateway' => 'sslcommerz']),
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
            if ($response->getStatusCode() !== 200 || !is_array($data)
                || empty($data['GatewayPageURL'])
                || !filter_var($data['GatewayPageURL'], FILTER_VALIDATE_URL)
                || !in_array(parse_url($data['GatewayPageURL'], PHP_URL_HOST), ['sandbox.sslcommerz.com', 'securepay.sslcommerz.com'], true)) {
                throw new \RuntimeException('SSLCOMMERZ did not return a valid hosted checkout URL.');
            }

            return redirect()->away($data['GatewayPageURL']);
        } catch (Throwable $e) {
            Log::warning('SSLCOMMERZ checkout initialization failed', ['order_id' => $order->getKey(), 'exception' => get_class($e)]);
            return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'sslcommerz'])
                ->with('error', trans('all.message.something_wrong'));
        }
    }

    public function status(): bool
    {
        return $this->tenantGatewayEnabled('sslcommerz')
            && filled($this->paymentGatewayOption['sslcommerz_store_id'] ?? null)
            && filled($this->paymentGatewayOption['sslcommerz_store_password'] ?? null)
            && filled($this->paymentGatewayOption['sslcommerz_mode'] ?? null);
    }

    public function success($order, $request): RedirectResponse
    {
        try {
            if (!$this->status()) {
                throw new \RuntimeException('Gateway is not enabled for this tenant.');
            }

            $validationId = $request->input('val_id');
            if (!is_string($validationId) || $validationId === '' || strlen($validationId) > 190) {
                throw new \RuntimeException('Missing provider validation reference.');
            }

            $sandbox = (string) $this->paymentGatewayOption['sslcommerz_mode'] === (string) GatewayMode::SANDBOX;
            $baseUrl = $sandbox
                ? 'https://sandbox.sslcommerz.com'
                : 'https://securepay.sslcommerz.com';
            $response = $this->http->get($baseUrl . '/validator/api/validationserverAPI.php', [
                'query' => [
                    'val_id' => $validationId,
                    'store_id' => $this->paymentGatewayOption['sslcommerz_store_id'],
                    'store_passwd' => $this->paymentGatewayOption['sslcommerz_store_password'],
                    'format' => 'json',
                ],
            ]);

            $data = json_decode((string) $response->getBody(), true);
            $currencyId = app(TenantSettings::class)->group('site')->get('site_default_currency');
            $currency = Currency::find($currencyId);
            $validStatuses = ['VALID', 'VALIDATED'];

            if ($response->getStatusCode() !== 200 || !is_array($data)
                || !in_array(strtoupper((string) ($data['status'] ?? '')), $validStatuses, true)
                || !hash_equals('CB-' . (string) $order->tenant_id . '-' . (string) $order->getKey(), (string) ($data['tran_id'] ?? ''))
                || !$currency
                || strtoupper((string) ($data['currency'] ?? '')) !== strtoupper((string) $currency->code)
                || number_format((float) ($data['amount'] ?? -1), 2, '.', '') !== number_format((float) $order->total, 2, '.', '')
                || blank($data['bank_tran_id'] ?? null)) {
                throw new \RuntimeException('SSLCOMMERZ transaction validation failed.');
            }

            $this->paymentService->verifiedPayment(
                $order,
                'sslcommerz',
                (string) $data['bank_tran_id'],
                (string) $data['amount'],
                (string) $data['currency']
            );

            return redirect()->route('payment.successful', ['order' => $order])
                ->with('success', trans('all.message.payment_successful'));
        } catch (Throwable $e) {
            Log::warning('SSLCOMMERZ callback rejected', ['order_id' => $order->getKey(), 'exception' => get_class($e)]);
            return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'sslcommerz'])
                ->with('error', trans('all.message.something_wrong'));
        }
    }

    public function fail($order, $request): RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])->with('error', trans('all.message.something_wrong'));
    }

    public function cancel($order, $request): RedirectResponse
    {
        return redirect()->route('home')->with('error', trans('all.message.payment_canceled'));
    }
}
