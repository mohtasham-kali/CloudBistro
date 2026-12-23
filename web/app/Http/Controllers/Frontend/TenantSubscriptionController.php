<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\FeaturePackage;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\SubscriptionPayment;
use App\Models\PlatformSetting;
use App\Services\Platform\SubscriptionEntitlementService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TenantSubscriptionController extends Controller
{
    public function show(Request $request, TenantContext $context)
    {
        $tenant = $context->requireCurrent();
        $this->authorizeBillingManager($request);
        app(SubscriptionEntitlementService::class)->synchronize($tenant);
        $subscription = $tenant->subscriptions()->with(['package.features', 'payments' => fn ($q) => $q->latest()])
            ->whereIn('status', ['active', 'grace_period'])
            ->where(function ($query): void { $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($query): void { $query->whereNull('ends_at')->orWhere('ends_at', '>=', now())->orWhere('grace_ends_at', '>=', now()); })
            ->latest('starts_at')->first();
        $latestRequest = $tenant->subscriptions()->with(['package:id,name,slug', 'payments' => fn ($q) => $q->latest()])
            ->whereIn('status', ['pending', 'rejected'])->latest()->first();
        $paymentDetails = PlatformSetting::query()
            ->whereIn('key', [
                'payment_bank_name', 'payment_account_title', 'payment_account_number',
                'payment_iban', 'payment_easypaisa_number', 'payment_instructions',
            ])->get(['key', 'value'])
            ->mapWithKeys(fn (PlatformSetting $setting) => [$setting->key => $setting->value === 'null' ? null : $setting->value]);
        if ($subscription) {
            $subscription->setAttribute('effective_price', $subscription->price_snapshot ?? $subscription->package?->price);
            $subscription->setAttribute('effective_currency', $subscription->currency_snapshot ?? $subscription->package?->currency);
        }
        return response()->json([
            'current_subscription' => $subscription,
            'latest_request' => $latestRequest,
            'available_packages' => FeaturePackage::where('is_active', true)->with('features')->orderBy('sort_order')->get(),
            'history' => $tenant->subscriptions()->with(['package:id,name,slug', 'payments'])->latest()->paginate(20),
            'entitlements' => app(SubscriptionEntitlementService::class)->features($tenant),
            'billing_enabled' => (bool) PlatformSetting::where('key', 'manual_billing_enabled')->first()?->value,
            'payment_details' => $paymentDetails,
        ]);
    }

    public function submit(Request $request, TenantContext $context)
    {
        $tenant = $context->requireCurrent();
        $this->authorizeBillingManager($request);
        $billing = PlatformSetting::where('key', 'manual_billing_enabled')->first();
        abort_if(!$billing || !(bool) $billing->value, 403, 'Manual subscription payments are currently disabled by the platform.');
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('feature_packages', 'id')->where('is_active', true)],
            'payment_channel' => ['required', Rule::in(['easypaisa', 'bank_transfer', 'other'])],
            'transaction_reference' => ['required', 'string', 'max:120', Rule::unique('subscription_payments')->where(fn ($query) => $query->where('payment_channel', $request->input('payment_channel')))],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $user = $request->user();
        abort_unless((int) $user->tenant_id === (int) $tenant->id, 403);

        $path = $request->file('proof')->store('subscription-proofs/'.$tenant->id, 'local');
        abort_if(!is_string($path) || $path === '', 500, 'The payment proof could not be stored securely.');
        try {
            DB::transaction(function () use ($tenant, $user, $data, $path) {
                $lockedTenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                abort_if($lockedTenant->subscriptions()->where('status', 'pending')->exists(), 409, 'A subscription payment request is already awaiting review.');
                $package = FeaturePackage::query()->whereKey($data['package_id'])->where('is_active', true)->with('features')->lockForUpdate()->firstOrFail();
                $subscription = TenantSubscription::create([
                    'tenant_id' => $tenant->id, 'feature_package_id' => $package->id, 'status' => 'pending',
                    'feature_snapshot' => $package->features->mapWithKeys(fn ($feature) => [$feature->feature_key => ['enabled' => $feature->is_enabled, 'limits' => $feature->limits]])->all(),
                    'package_name_snapshot' => $package->name,
                    'billing_period_snapshot' => $package->billing_period,
                    'grace_period_days_snapshot' => $package->grace_period_days,
                ]);
                SubscriptionPayment::create([
                    'tenant_id' => $tenant->id, 'tenant_subscription_id' => $subscription->id,
                    'submitted_by' => $user->id, 'payment_channel' => $data['payment_channel'],
                    'transaction_reference' => $data['transaction_reference'],
                    'amount' => $package->price, 'currency' => $package->currency,
                    'paid_at' => $data['paid_at'], 'proof_disk' => 'local', 'proof_path' => $path,
                    'status' => 'pending',
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json(['message' => 'Payment proof submitted. Subscription remains pending until Super Admin review.'], 201);
    }

    private function authorizeBillingManager(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['Admin', 'Owner']), 403, 'Only restaurant owners and administrators can manage billing.');
    }

    public function proof(int $paymentId, TenantContext $context)
    {
        $tenant = $context->requireCurrent();
        $this->authorizeBillingManager(request());
        $payment = SubscriptionPayment::where('tenant_id', $tenant->id)->findOrFail($paymentId);
        abort_unless(Storage::disk($payment->proof_disk)->exists($payment->proof_path), 404);
        return Storage::disk($payment->proof_disk)->download($payment->proof_path, 'payment-proof-'.$payment->id.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    }
}