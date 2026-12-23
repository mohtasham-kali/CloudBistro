<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\FeaturePackage;
use App\Models\SubscriptionPayment;
use App\Models\TenantSubscription;
use App\Support\Platform\PlatformAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PlatformSubscriptionController extends Controller
{
    public function packages()
    {
        $this->ensureStarterPackages();
        $packages = FeaturePackage::with('features')->orderBy('sort_order')->orderBy('name')->paginate(25);
        return view('platform.billing.packages', compact('packages'));
    }

    private function ensureStarterPackages(): void
    {
        $catalog = [
            ['name' => 'Starter', 'slug' => 'starter', 'description' => 'For a single-location restaurant getting started.', 'price' => 2500, 'sort_order' => 10, 'features' => ['pos' => true]],
            ['name' => 'Growth', 'slug' => 'growth', 'description' => 'For growing restaurants that need online ordering and insights.', 'price' => 6500, 'sort_order' => 20, 'features' => ['pos' => true, 'branches' => true, 'online_orders' => true, 'delivery' => true, 'analytics' => true]],
            ['name' => 'Enterprise', 'slug' => 'enterprise', 'description' => 'Full Cloud Bistro capabilities for multi-branch operations.', 'price' => 15000, 'sort_order' => 30, 'features' => ['pos' => true, 'branches' => true, 'online_orders' => true, 'delivery' => true, 'kiosk' => true, 'analytics' => true, 'ai_tools' => true, 'custom_domain' => true]],
        ];
        $allFeatures = ['branches', 'pos', 'online_orders', 'delivery', 'kiosk', 'analytics', 'ai_tools', 'custom_domain'];
        foreach ($catalog as $item) {
            $enabled = $item['features'];
            unset($item['features']);
            $package = FeaturePackage::firstOrCreate(['slug' => $item['slug']], array_merge($item, [
                'currency' => 'PKR', 'billing_period' => 'monthly', 'grace_period_days' => 7, 'is_active' => true,
            ]));
            if ($package->wasRecentlyCreated || !$package->features()->exists()) {
                $features = [];
                foreach ($allFeatures as $key) {
                    $features[] = ['key' => $key, 'label' => ucwords(str_replace('_', ' ', $key)), 'enabled' => (bool) ($enabled[$key] ?? false), 'limits' => null];
                }
                $this->syncFeatures($package, $features);
            }
        }
    }

    public function storePackage(Request $request, PlatformAudit $audit)
    {
        $data = $this->validatedPackage($request);
        $features = $data['features'] ?? [];
        unset($data['features']);
        $package = DB::transaction(function () use ($data, $features) {
            $package = FeaturePackage::create($data);
            $this->syncFeatures($package, $features);
            return $package->load('features');
        });
        $audit->record('billing.package.created', $package, ['slug' => $package->slug]);
        return back()->with('status', 'Package created.');
    }

    public function updatePackage(Request $request, int $packageId, PlatformAudit $audit)
    {
        $package = FeaturePackage::with('features')->findOrFail($packageId);
        $data = $this->validatedPackage($request, $package->id);
        $hasFeatures = array_key_exists('features', $data);
        $features = $data['features'] ?? [];
        unset($data['features']);
        $before = [];
        $after = DB::transaction(function () use ($packageId, $data, $features, $hasFeatures, &$before) {
            $package = FeaturePackage::with('features')->whereKey($packageId)->lockForUpdate()->firstOrFail();
            $before = $package->only(['name', 'slug', 'description', 'price', 'currency', 'billing_period', 'grace_period_days', 'is_active', 'sort_order']);
            $before['features'] = $package->features->map(fn ($feature) => ['key' => $feature->feature_key, 'label' => $feature->label, 'enabled' => $feature->is_enabled, 'limits' => $feature->limits])->all();
            $package->update($data);
            if ($hasFeatures) {
                $this->syncFeatures($package, $features);
            }
            return $package->fresh()->load('features');
        });
        $afterData = $after->only(['name', 'slug', 'description', 'price', 'currency', 'billing_period', 'grace_period_days', 'is_active', 'sort_order']);
        $afterData['features'] = $after->features->map(fn ($feature) => ['key' => $feature->feature_key, 'label' => $feature->label, 'enabled' => $feature->is_enabled, 'limits' => $feature->limits])->all();
        $audit->record('billing.package.updated', $package, ['before' => $before, 'after' => $afterData]);
        return back()->with('status', 'Package updated.');
    }

    public function payments(Request $request)
    {
        $payments = SubscriptionPayment::with(['tenant' => fn ($query) => $query->withTrashed(), 'subscription.package:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()->paginate(30)->withQueryString();
        return view('platform.billing.payments', compact('payments'));
    }

    public function proof(int $paymentId)
    {
        $payment = SubscriptionPayment::findOrFail($paymentId);
        abort_unless(Storage::disk($payment->proof_disk)->exists($payment->proof_path), 404);
        return Storage::disk($payment->proof_disk)->download($payment->proof_path, 'payment-proof-'.$payment->id.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    }

    public function approve(int $paymentId, PlatformAudit $audit)
    {
        $adminId = request()->user('platform_admin')->id;
        $payment = DB::transaction(function () use ($paymentId, $adminId) {
            $payment = SubscriptionPayment::whereKey($paymentId)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'pending', 409, 'This payment has already been reviewed.');
            $subscription = TenantSubscription::whereKey($payment->tenant_subscription_id)->lockForUpdate()->firstOrFail();
            $package = FeaturePackage::whereKey($subscription->feature_package_id)->firstOrFail();
            $tenant = $subscription->tenant()->lockForUpdate()->firstOrFail();

            $now = now();
            $previous = $tenant->subscriptions()->whereIn('status', ['active', 'grace_period'])
                ->where(function ($query) use ($now): void {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>', $now)->orWhere('grace_ends_at', '>', $now);
                })->latest('ends_at')->first();
            $startsAfterCurrent = $previous?->ends_at !== null && $previous->ends_at->isFuture();
            $start = $startsAfterCurrent ? $previous->ends_at->copy() : $now;
            $end = ($subscription->billing_period_snapshot ?? $package->billing_period) === 'yearly' ? $start->copy()->addYear() : $start->copy()->addMonth();
            $graceDays = $subscription->grace_period_days_snapshot ?? $package->grace_period_days;
            $packageName = $subscription->package_name_snapshot ?? $package->name;
            $graceEnd = $graceDays > 0 ? $end->copy()->addDays($graceDays) : null;
            $featureSnapshot = $subscription->feature_snapshot ?? $package->features->mapWithKeys(fn ($feature) => [$feature->feature_key => ['enabled' => $feature->is_enabled, 'limits' => $feature->limits]])->all();

            if ($previous && !$startsAfterCurrent) {
                $previous->update(['status' => 'replaced']);
            }
            $subscription->update([
                'status' => 'active', 'feature_snapshot' => $featureSnapshot,
                'starts_at' => $start, 'ends_at' => $end,
                'grace_ends_at' => $graceEnd, 'approved_by' => $adminId,
                'previous_subscription_id' => $previous?->id,
            ]);
            $payment->update(['status' => 'approved', 'reviewed_by' => $adminId, 'reviewed_at' => $now, 'rejection_reason' => null]);
            if (!$startsAfterCurrent) {
                $tenant->update([
                    'assigned_plan_name' => $packageName,
                    'subscription_status' => 'active',
                    'subscription_ends_at' => $end,
                ]);
            }
            return $payment->fresh(['tenant', 'subscription.package']);
        });
        $audit->record('billing.payment.approved', $payment, ['amount' => $payment->amount, 'currency' => $payment->currency, 'reference' => $payment->transaction_reference], $payment->tenant_id);
        $message = $payment->subscription?->starts_at?->isFuture()
            ? 'Payment approved. The new subscription is scheduled to start after the current plan ends.'
            : 'Payment approved and subscription activated.';
        return back()->with('status', $message);
    }

    public function reject(Request $request, int $paymentId, PlatformAudit $audit)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $adminId = $request->user('platform_admin')->id;
        $payment = DB::transaction(function () use ($paymentId, $data, $adminId) {
            $payment = SubscriptionPayment::whereKey($paymentId)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'pending', 409, 'This payment has already been reviewed.');
            $payment->update(['status' => 'rejected', 'reviewed_by' => $adminId, 'reviewed_at' => now(), 'rejection_reason' => $data['reason']]);
            TenantSubscription::whereKey($payment->tenant_subscription_id)->update(['status' => 'rejected']);
            return $payment->fresh();
        });
        $audit->record('billing.payment.rejected', $payment, ['reason' => $data['reason']], $payment->tenant_id);
        return back()->with('status', 'Payment rejected. The restaurant can submit a new payment.');
    }

    private function validatedPackage(Request $request, ?int $id = null): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:120', Rule::unique('feature_packages', 'slug')->ignore($id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', 'regex:/^[A-Z]{3}$/'],
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:90'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'features' => ['nullable', 'array', 'max:8'],
            'features.*.key' => ['required', 'distinct', Rule::in(['branches', 'pos', 'online_orders', 'delivery', 'kiosk', 'analytics', 'ai_tools', 'custom_domain'])],
            'features.*.label' => ['required', 'string', 'max:150'],
            'features.*.enabled' => ['required', 'boolean'],
            'features.*.limits' => ['nullable', 'array'],
        ]);
    }

    private function syncFeatures(FeaturePackage $package, array $features): void
    {
        $package->features()->delete();
        foreach ($features as $feature) {
            $package->features()->create([
                'feature_key' => $feature['key'], 'label' => $feature['label'],
                'is_enabled' => (bool) $feature['enabled'], 'limits' => $feature['limits'] ?? null,
            ]);
        }
    }
}