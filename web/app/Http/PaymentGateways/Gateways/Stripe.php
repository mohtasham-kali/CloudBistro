<?php

namespace App\Http\PaymentGateways\Gateways;

use App\Models\CapturePaymentNotification;

use App\Enums\Activity;
use App\Models\Currency;
use App\Models\PaymentGateway;
use App\Services\PaymentAbstract;
use App\Services\PaymentService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe as StripeClient;

class Stripe extends PaymentAbstract
{

    public bool $response = false;

    public function __construct()
    {
        $paymentService = new PaymentService();
        parent::__construct($paymentService);

        if ($this->tenantGatewayConfigured('stripe', ['stripe_secret'])) {
            $this->gateway = new StripeClient\StripeClient($this->paymentGatewayOption['stripe_secret']);
        }
    }

    public function payment($order, $request) : \Illuminate\Http\RedirectResponse
    {
        try {
            $currencyCode = 'USD';
            $currencyId   = app(\App\Services\TenantSettings::class)->group('site')->get('site_default_currency');
            if (!blank($currencyId)) {
                $currency = Currency::find($currencyId);
                if ($currency) {
                    $currencyCode = $currency->code;
                }
            }

            $response = $this->gateway->charges->create([
                'amount'      => (int) round((float) $order->total * 100),
                'currency'    => $currencyCode,
                'source'      => $request->stripeToken,
                'description' => (string) $order->order_serial_no,
                'metadata'    => [
                    'order_id' => (string) $order->getKey(),
                    'order_serial_no' => (string) $order->order_serial_no,
                ],
            ]);

            if (isset($response->status) && $response->status == 'succeeded') {
                $capturePaymentNotification = CapturePaymentNotification::query()->where([
                    ['order_id', $order->id]
                ]);
                $capturePaymentNotification?->delete();
                $token = $response->id;
                CapturePaymentNotification::create([
                    'order_id'   => $order->id,
                    'token'      => $token,
                    'created_at' => now()
                ]);
                return redirect()->away(
                    route('payment.success', ['paymentGateway' => 'stripe', 'order' => $order, 'token' => $token])
                );
            } else {
                return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'stripe'])->with(
                    'error',
                    trans('all.message.something_wrong')
                );
            }
        } catch (Exception $e) {
            Log::info($e->getMessage());
            return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'stripe'])->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function status(): bool
    {
        return $this->tenantGatewayConfigured('stripe', ['stripe_secret']);
    }

    public function success($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {
            $plainToken = (string) $request->input('token', '');
            if ($plainToken === '') {
                throw new \RuntimeException('Missing Stripe charge reference.');
            }

            $capture = CapturePaymentNotification::query()
                ->where('order_id', $order->getKey())
                ->where('token', $plainToken)
                ->first();

            if (!$capture) {
                throw new \RuntimeException('Stripe charge reference was not issued for this order.');
            }

            $charge = $this->gateway->charges->retrieve($capture->token, []);
            $currencyId = app(\App\Services\TenantSettings::class)->group('site')->get('site_default_currency');
            $currency = Currency::find($currencyId);
            $verifiedAmount = isset($charge->amount)
                ? number_format(((int) $charge->amount) / 100, 2, '.', '')
                : null;

            if (($charge->status ?? null) !== 'succeeded'
                || !$currency
                || strtoupper((string) ($charge->currency ?? '')) !== strtoupper((string) $currency->code)
                || (string) ($charge->description ?? '') !== (string) $order->order_serial_no
                || (int) ($charge->metadata->order_id ?? 0) !== (int) $order->getKey()
                || (string) ($charge->metadata->order_serial_no ?? '') !== (string) $order->order_serial_no
                || $verifiedAmount === null) {
                throw new \RuntimeException('Stripe charge verification failed.');
            }

            $this->paymentService->verifiedPayment(
                $order,
                'stripe',
                (string) $charge->id,
                $verifiedAmount,
                strtoupper((string) $charge->currency)
            );

            $capture->delete();

            return redirect()->route('payment.successful', ['order' => $order])
                ->with('success', trans('all.message.payment_successful'));
        } catch (Exception $e) {
            Log::warning('Stripe callback rejected', ['order_id' => $order->getKey(), 'exception' => get_class($e)]);
            return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'stripe'])
                ->with('error', trans('all.message.something_wrong'));
        }
    }

    public function fail($order, $request) : \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])->with(
            'error',
            trans('all.message.something_wrong')
        );
    }

    public function cancel($order, $request) : \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('home')->with('error', trans('all.message.payment_canceled'));
    }
}
