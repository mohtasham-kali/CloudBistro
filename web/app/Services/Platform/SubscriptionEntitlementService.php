<?php

namespace App\Services\Platform;

use App\Models\Tenant;

class SubscriptionEntitlementService
{

    public function synchronize(Tenant $tenant): void
    {
        $now = now();

        $tenant->subscriptions()
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->whereNotNull('grace_ends_at')
            ->where('grace_ends_at', '>=', $now)
            ->update(['status' => 'grace_period']);

        $tenant->subscriptions()
            ->whereIn('status', ['active', 'grace_period'])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->where(function ($query) use ($now): void {
                $query->whereNull('grace_ends_at')->orWhere('grace_ends_at', '<', $now);
            })
            ->update(['status' => 'expired']);

        $current = $tenant->subscriptions()->with('package')
            ->whereIn('status', ['active', 'grace_period'])
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now)->orWhere('grace_ends_at', '>=', $now);
            })
            ->latest('starts_at')->first();

        $latestExpired = $tenant->subscriptions()->with('package')->where('status', 'expired')->latest('ends_at')->first();
        $latestRequest = $tenant->subscriptions()->latest('created_at')->first();
        $fallbackStatus = in_array($latestRequest?->status, ['pending', 'rejected', 'suspended'], true)
            ? $latestRequest->status
            : $tenant->subscription_status;
        $status = $current?->status ?? ($latestExpired ? 'expired' : $fallbackStatus);
        $endsAt = $current?->ends_at ?? ($latestExpired?->ends_at ?? $tenant->subscription_ends_at);
        $planName = $current?->package_name_snapshot
            ?? $current?->package?->name
            ?? $latestExpired?->package_name_snapshot
            ?? $latestExpired?->package?->name
            ?? $tenant->assigned_plan_name;

        if ($tenant->subscription_status !== $status
            || $tenant->subscription_ends_at != $endsAt
            || $tenant->assigned_plan_name !== $planName) {
            $tenant->update([
                'subscription_status' => $status,
                'subscription_ends_at' => $endsAt,
                'assigned_plan_name' => $planName,
            ]);
        }
    }

    public function allows(Tenant $tenant, string $feature): bool
    {
        $this->synchronize($tenant);
        $subscription = $tenant->subscriptions()
            ->with('package.features')
            ->whereIn('status', ['active', 'grace_period'])
            ->where(function ($query): void { $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now())
                    ->orWhere('grace_ends_at', '>=', now());
            })
            ->latest('starts_at')->first();

        if (!$subscription) {
            return false;
        }

        $snapshot = $subscription->feature_snapshot ?? [];
        if ($subscription->feature_snapshot !== null) {
            return (bool) ($snapshot[$feature]['enabled'] ?? false);
        }

        $entitlement = $subscription->package?->features->firstWhere('feature_key', $feature);
        return $entitlement !== null && $entitlement->is_enabled;
    }

    public function features(Tenant $tenant): array
    {
        $this->synchronize($tenant);
        $subscription = $tenant->subscriptions()->with('package.features')
            ->whereIn('status', ['active', 'grace_period'])
            ->where(function ($query): void { $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now())->orWhere('grace_ends_at', '>=', now());
            })
            ->latest('starts_at')->first();

        if (!$subscription) {
            return [];
        }

        if (is_array($subscription->feature_snapshot)) {
            return $subscription->feature_snapshot;
        }

        if (!$subscription->package) {
            return [];
        }

        return $subscription->package->features->mapWithKeys(fn ($feature) => [
            $feature->feature_key => ['enabled' => $feature->is_enabled, 'limits' => $feature->limits],
        ])->all();
    }
}