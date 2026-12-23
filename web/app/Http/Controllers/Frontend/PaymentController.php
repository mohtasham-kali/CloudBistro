<?php

namespace App\Http\Controllers\Frontend;


use App\Enums\Activity;
use App\Enums\PaymentStatus;
use App\Http\Requests\PaymentRequest;
use App\Libraries\AppLibrary;
use App\Models\Currency;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\TenantGatewayOption;
use App\Models\ThemeSetting;
use App\Services\PaymentManagerService;
use App\Services\TenantSettings;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PaymentController extends Controller
{
    private PaymentManagerService $paymentManagerService;

    public function __construct(PaymentManagerService $paymentManagerService)
    {
        $this->paymentManagerService = $paymentManagerService;
    }

    private function assertOrderTenant(Order $order): void
    {
        abort_unless((int) $order->tenant_id === (int) app(\App\Support\Tenancy\TenantContext::class)->requireCurrent()->id, 404);
    }

    public function index(
        Order $order
    ): \Illuminate\Contracts\View\Factory | \Illuminate\Contracts\View\View | \Illuminate\Contracts\Foundation\Application | \Illuminate\Http\RedirectResponse {
        $this->assertOrderTenant($order);

        $credit = false;
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent();
        $tenantGatewayStatuses = TenantGatewayOption::query()
            ->where('tenant_id', $tenant->getKey())
            ->where('gateway_type', 'payment')
            ->where('gateway_id', '>', 1)
            ->where('option', 'like', '%_status')
            ->pluck('value', 'gateway_id');

        $paymentGateways = PaymentGateway::query()
            ->whereNotIn('id', [1])
            ->get()
            ->filter(function (PaymentGateway $gateway) use ($tenantGatewayStatuses): bool {
                $gateway->setAttribute('status', (int) ($tenantGatewayStatuses[$gateway->getKey()] ?? 0));
                return (int) $gateway->status === Activity::ENABLE
                    && $this->paymentManagerService->gateway($gateway->slug)->status();
            })->values();

        $tenantSettings = app(TenantSettings::class);
        $company = $tenantSettings->group('company')->all();
        $logo = ThemeSetting::query()
            ->where('settingable_type', Tenant::class)
            ->where('settingable_id', $tenant->getKey())
            ->where('key', 'theme_logo')
            ->first();
        $faviconLogo = ThemeSetting::query()
            ->where('settingable_type', Tenant::class)
            ->where('settingable_id', $tenant->getKey())
            ->where('key', 'theme_favicon_logo')
            ->first();
        $currency = Currency::findOrFail($tenantSettings->group('site')->get('site_default_currency'));
        if ($order?->user?->balance >= $order->total) {
            $credit = true;
        }

        if (blank($order->transaction) && $order->payment_status === PaymentStatus::UNPAID) {
            return view('payment', [
                'company'         => $company,
                'logo'            => $logo,
                'currency'        => $currency,
                'faviconLogo'     => $faviconLogo,
                'paymentGateways' => $paymentGateways,
                'order'           => $order,
                'creditAmount'    => AppLibrary::currencyAmountFormat($order?->user?->balance),
                'credit'          => $credit
            ]);
        }
        return redirect()->route('home')->with('error', trans('all.message.payment_canceled'));
    }

    public function payment(Order $order, PaymentRequest $request)
    {
        $this->assertOrderTenant($order);

        if ($this->paymentManagerService->gateway($request->paymentMethod)->status()) {
            $className = 'App\\Http\\PaymentGateways\\PaymentRequests\\' . ucfirst($request->paymentMethod);
            $gateway   = new $className;
            $request->validate($gateway->rules());
            return $this->paymentManagerService->gateway($request->paymentMethod)->payment($order, $request);
        } else {
            return redirect()->route('payment.index', ['order' => $order])->with(
                'error',
                trans('all.message.payment_gateway_disable')
            );
        }
    }

    public function success(PaymentGateway $paymentGateway, Order $order, Request $request)
    {
        $this->assertOrderTenant($order);

        $gateway = $this->paymentManagerService->gateway($paymentGateway->slug);
        if (!$gateway->status()) {
            return redirect()->route('payment.fail', [
                'order' => $order,
                'paymentGateway' => $paymentGateway->slug,
            ])->with('error', trans('all.message.payment_gateway_disable'));
        }

        return $gateway->success($order, $request);
    }

    public function fail(PaymentGateway $paymentGateway, Order $order, Request $request)
    {
        $this->assertOrderTenant($order);

        return $this->paymentManagerService->gateway($paymentGateway->slug)->fail($order, $request);
    }

    public function cancel(PaymentGateway $paymentGateway, Order $order, Request $request)
    {
        $this->assertOrderTenant($order);

        return $this->paymentManagerService->gateway($paymentGateway->slug)->cancel($order, $request);
    }

    public function successful(
        Order $order
    ): \Illuminate\Contracts\View\Factory | \Illuminate\Contracts\View\View | \Illuminate\Contracts\Foundation\Application | \Illuminate\Http\RedirectResponse {
        $this->assertOrderTenant($order);

        $tenant = app(\App\Support\Tenancy\TenantContext::class)->requireCurrent();
        $tenantSettings = app(TenantSettings::class);
        $company = $tenantSettings->group('company')->all();
        $logo = ThemeSetting::query()
            ->where('settingable_type', Tenant::class)
            ->where('settingable_id', $tenant->getKey())
            ->where('key', 'theme_logo')
            ->first();
        $faviconLogo = ThemeSetting::query()
            ->where('settingable_type', Tenant::class)
            ->where('settingable_id', $tenant->getKey())
            ->where('key', 'theme_favicon_logo')
            ->first();

        if (!blank($order->transaction)) {
            return view('paymentSuccess', [
                'company'     => $company,
                'logo'        => $logo,
                'faviconLogo' => $faviconLogo,
                'order'       => $order,
            ]);
        }
        return redirect()->route('home')->with('error', trans('all.message.payment_canceled'));
    }
}
