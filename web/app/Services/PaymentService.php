<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    public function payment($order, $gatewaySlug, $transactionNo, ?string $verifiedAmount = null, ?string $verifiedCurrency = null)
    {
        if ($verifiedAmount === null || $verifiedCurrency === null) {
            throw new RuntimeException('Payment cannot be recorded without server-verified amount and currency.');
        }

        return $this->verifiedPayment($order, (string) $gatewaySlug, (string) $transactionNo, $verifiedAmount, $verifiedCurrency);
    }

    /**
     * Record a payment only after the gateway adapter has independently verified it.
     * The order row lock makes browser retries and concurrent callbacks idempotent.
     */
    public function verifiedPayment($order, string $gatewaySlug, string $transactionNo, string $verifiedAmount, string $verifiedCurrency)
    {
        $this->assertOrderTenant($order);

        $gatewaySlug = trim($gatewaySlug);
        $transactionNo = trim($transactionNo);
        $verifiedCurrency = strtoupper(trim($verifiedCurrency));

        if (!preg_match('/^[a-z0-9_-]{1,64}$/i', $gatewaySlug)
            || $transactionNo === ''
            || strlen($transactionNo) > 190
            || !preg_match('/^[A-Z]{3,12}$/', $verifiedCurrency)) {
            throw new RuntimeException('Payment verification data is incomplete.');
        }

        $verifiedAmount = $this->normalizeMoney($verifiedAmount);

        return DB::transaction(function () use ($order, $gatewaySlug, $transactionNo, $verifiedAmount, $verifiedCurrency) {
            $lockedOrder = $order->newQuery()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->assertOrderTenant($lockedOrder);

            if ($this->normalizeMoney((string) $lockedOrder->total) !== $verifiedAmount) {
                throw new RuntimeException('Verified payment amount does not match the order.');
            }

            $currencyId = app(TenantSettings::class)->group('site')->get('site_default_currency');
            $currency = Currency::find($currencyId);
            if (!$currency || strtoupper((string) $currency->code) !== $verifiedCurrency) {
                throw new RuntimeException('Verified payment currency does not match the tenant currency.');
            }

            $tenantId = app(TenantContext::class)->requireCurrent()->getKey();

            // Reserve the provider reference in a tenant-scoped table with unique
            // constraints. This closes the race where two different order locks
            // could otherwise accept the same provider reference concurrently.
            DB::table('tenant_payment_references')->insertOrIgnore([
                'tenant_id' => $tenantId,
                'order_id' => $lockedOrder->getKey(),
                'gateway_slug' => $gatewaySlug,
                'transaction_no' => $transactionNo,
                'amount' => $verifiedAmount,
                'currency_code' => $verifiedCurrency,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $reservation = DB::table('tenant_payment_references')
                ->where('tenant_id', $tenantId)
                ->where('gateway_slug', $gatewaySlug)
                ->where('transaction_no', $transactionNo)
                ->lockForUpdate()
                ->first();

            if (!$reservation
                || (int) $reservation->order_id !== (int) $lockedOrder->getKey()
                || $this->normalizeMoney((string) $reservation->amount) !== $verifiedAmount
                || strtoupper((string) $reservation->currency_code) !== $verifiedCurrency) {
                throw new RuntimeException('Payment reference has already been used.');
            }

            // Also check pre-reservation transactions created by older application
            // versions. Transaction queries are tenant-scoped by BelongsToTenant.
            $existingReference = Transaction::query()
                ->where('payment_method', $gatewaySlug)
                ->where('transaction_no', $transactionNo)
                ->first();

            if ($existingReference) {
                if ((int) $existingReference->order_id !== (int) $lockedOrder->getKey()
                    || $this->normalizeMoney((string) $existingReference->amount) !== $verifiedAmount
                    || $existingReference->type !== 'payment') {
                    throw new RuntimeException('Payment reference has already been used.');
                }

                if ((int) $lockedOrder->payment_status !== (int) PaymentStatus::PAID) {
                    $lockedOrder->payment_status = PaymentStatus::PAID;
                    $lockedOrder->save();
                }

                return $existingReference;
            }

            $existingOrderPayment = $lockedOrder->transaction()->first();
            if ($existingOrderPayment) {
                throw new RuntimeException('This order already has a recorded transaction.');
            }

            $transaction = Transaction::create([
                'order_id' => $lockedOrder->getKey(),
                'transaction_no' => $transactionNo,
                'amount' => $lockedOrder->total,
                'payment_method' => $gatewaySlug,
                'sign' => '+',
                'type' => 'payment',
            ]);

            $lockedOrder->payment_status = PaymentStatus::PAID;
            $lockedOrder->save();

            return $transaction;
        });
    }

    private function normalizeMoney(string $amount): string
    {
        $amount = trim($amount);
        if ($amount === '' || !preg_match('/^\\d+(?:\\.\\d+)?$/', $amount)) {
            throw new RuntimeException('Payment amount is invalid.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        if (strlen($fraction) > 6) {
            throw new RuntimeException('Payment amount has unsupported precision.');
        }

        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;

        return $whole . '.' . str_pad($fraction, 6, '0');
    }

    public function cashBack($order, $gatewaySlug, $transactionNo)
    {
        $this->assertOrderTenant($order);
        $transaction = $order->transaction()->first();
        if ($transaction) {
            $transaction = Transaction::create([
                'order_id'       => $order->id,
                'transaction_no' => $transactionNo,
                'amount'         => $order->total,
                'payment_method' => $gatewaySlug,
                'sign'           => '-',
                'type'           => 'cash_back'
            ]);

            $user = User::where('tenant_id', app(TenantContext::class)->requireCurrent()->id)->find($order->user_id);
            if ($user) {
                $user->balance = ($user->balance + $order->total);
                $user->save();
            }
        }

        return $transaction;
    }

    private function assertOrderTenant($order): void
    {
        abort_unless((int) $order->tenant_id === (int) app(TenantContext::class)->requireCurrent()->id, 404);
    }
}
