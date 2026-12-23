<?php

namespace App\Http\PaymentGateways\Gateways;

use App\Services\PaymentAbstract;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;

class Payfast extends PaymentAbstract
{
    public function __construct()
    {
        parent::__construct(new PaymentService());
    }

    public function status(): bool
    {
        // The legacy file contained a duplicate Paystack implementation and
        // did not implement PayFast's server-side validation contract.
        return false;
    }

    public function payment($order, $request): RedirectResponse
    {
        return $this->fail($order, $request);
    }

    public function success($order, $request): RedirectResponse
    {
        return $this->fail($order, $request);
    }

    public function fail($order, $request): RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])
            ->with('error', trans('all.message.something_wrong'));
    }

    public function cancel($order, $request): RedirectResponse
    {
        return redirect()->route('payment.index', ['order' => $order])
            ->with('error', trans('all.message.payment_canceled'));
    }
}
