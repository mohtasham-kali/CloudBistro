<?php

namespace App\Http\PaymentGateways\Gateways;

use App\Models\CapturePaymentNotification;
use App\Models\Currency;
use App\Services\TenantSettings;
use App\Models\User;
use App\Services\PaymentAbstract;
use App\Services\PaymentService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Credit extends PaymentAbstract
{
    public bool $response = false;

    public function __construct()
    {
        $paymentService = new PaymentService();
        parent::__construct($paymentService);
    }

    public function payment($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {
            if ($order?->user?->balance >= $order->total && !$order->transaction()->exists()) {
                CapturePaymentNotification::query()->where('order_id', $order->id)->delete();
                $token = bin2hex(random_bytes(32));
                CapturePaymentNotification::create([
                    'order_id' => $order->id,
                    'token' => hash('sha256', $token),
                    'created_at' => now(),
                ]);

                return redirect()->away(
                    route('payment.success', ['paymentGateway' => 'credit', 'order' => $order, 'token' => $token])
                );
            }

            return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'credit'])
                ->with('error', trans('all.message.something_wrong'));
        } catch (Exception $e) {
            Log::warning('Credit payment initiation failed', ['order_id' => $order->getKey(), 'exception' => get_class($e)]);
            return redirect()->route('payment.index', ['order' => $order, 'paymentGateway' => 'credit'])
                ->with('error', trans('all.message.something_wrong'));
        }
    }

    public function status(): bool
    {
        return $this->tenantGatewayEnabled('credit');
    }

    public function success($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {
            DB::transaction(function () use ($order, $request): void {
                $plainToken = (string) $request->input('token', '');
                if ($plainToken === '') {
                    return;
                }

                $tokenHash = hash('sha256', $plainToken);
                $lockedOrder = $order->newQuery()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
                $existingPayment = $lockedOrder->transaction()->first();

                if ($existingPayment) {
                    if ($existingPayment->payment_method !== 'credit'
                        || !hash_equals((string) $existingPayment->transaction_no, $tokenHash)
                        || $existingPayment->type !== 'payment') {
                        throw new \RuntimeException('Order already has a different payment transaction.');
                    }

                    $capture = CapturePaymentNotification::query()
                        ->where('order_id', $lockedOrder->getKey())
                        ->where('token', $tokenHash)
                        ->lockForUpdate()
                        ->first();
                    $capture?->delete();
                    $this->response = true;
                    return;
                }

                $capture = CapturePaymentNotification::query()
                    ->where('order_id', $lockedOrder->getKey())
                    ->where('token', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                if (!$capture) {
                    return;
                }

                $user = User::query()->lockForUpdate()->find($lockedOrder->user_id);
                if (!$user || (float) $user->balance < (float) $lockedOrder->total) {
                        throw new \RuntimeException('Insufficient restaurant credit balance.');
                }

                $currencyId = app(TenantSettings::class)->group('site')->get('site_default_currency');
                $currency = Currency::find($currencyId);
                if (!$currency) {
                    throw new \RuntimeException('Tenant currency is not configured.');
                }

                $user->balance = (float) $user->balance - (float) $lockedOrder->total;
                $user->save();

                $this->paymentService->verifiedPayment(
                        $lockedOrder,
                        'credit',
                        $tokenHash,
                        (string) $lockedOrder->total,
                    (string) $currency->code
                );

                $capture->delete();
                $this->response = true;
            });

            if ($this->response) {
                return redirect()->route('payment.successful', ['order' => $order])
                    ->with('success', trans('all.message.payment_successful'));
            }

            return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'credit'])
                ->with('error', trans('all.message.something_wrong'));
        } catch (Exception $e) {
            Log::warning('Credit payment callback rejected', ['order_id' => $order->getKey(), 'exception' => get_class($e)]);
            return redirect()->route('payment.fail', ['order' => $order, 'paymentGateway' => 'credit'])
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
