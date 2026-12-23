@extends('platform.layout')
@section('title','Platform overview')
@section('content')
<h1>Platform overview</h1><p class="muted">Tenant lifecycle, subscription metadata, verified-domain state, mobile app registrations and recent privileged activity.</p>
<div class="grid">
@foreach(['total'=>'All restaurants','active'=>'Active','suspended'=>'Suspended','pending_domains'=>'Pending domains','active_apps'=>'Active app registrations'] as $key=>$label)
<div class="panel"><div class="muted">{{ $label }}</div><h1>{{ $counts[$key] }}</h1></div>
@endforeach
</div>
<h2>Billing overview · {{ $billingMetrics['currency'] }}</h2>
<div class="grid">
    <div class="panel"><div class="muted">Monthly expected revenue</div><h1>{{ number_format($billingMetrics['expected_monthly'], 2) }}</h1><span class="muted">Active monthly plans plus yearly plans divided by 12</span></div>
    <div class="panel"><div class="muted">Payments received this month</div><h1>{{ number_format($billingMetrics['received_month'], 2) }}</h1><span class="muted">Approved in the current calendar month</span></div>
    <div class="panel"><div class="muted">Pending payment value</div><h1>{{ number_format($billingMetrics['pending_amount'], 2) }}</h1><span class="muted">{{ $billingMetrics['pending_count'] }} requests awaiting review</span><p><a class="btn secondary" href="{{ route('platform.billing.payments',['status'=>'pending']) }}">Review payments</a></p></div>
    <div class="panel"><div class="muted">Overdue subscriptions</div><h1>{{ $billingMetrics['overdue_count'] }}</h1><span class="muted">Active/grace records past their end date</span></div>
</div>
<section class="panel"><h2>Restaurant portfolio</h2><table><thead><tr><th>Restaurant</th><th>Subscription</th><th>Domains</th><th>App releases / registrations</th><th>Status</th></tr></thead><tbody>
@forelse($tenants as $tenant)<tr><td><strong>{{ $tenant->name }}</strong><br><span class="muted">#{{ $tenant->id }} · {{ $tenant->slug }}</span></td>
<td>{{ $tenant->assigned_plan_name ?: 'No plan assigned' }}<br><span class="muted">{{ $tenant->subscription_status }} @if($tenant->subscription_ends_at) · ends {{ $tenant->subscription_ends_at->format('Y-m-d') }} @endif</span></td>
<td>@forelse($tenant->domains as $domain)<div>{{ $domain->domain }} <span class="muted">({{ $domain->status }})</span></div>@empty<span class="muted">No domains</span>@endforelse</td>
<td>{{ $tenant->app_release_channel }} release · minimum {{ $tenant->minimum_app_version ?: 'not set' }}<br><span class="muted">{{ $tenant->app_installations_count }} app registrations</span>
@foreach($tenant->appInstallations as $app)<div class="muted">{{ $app->app_type }} / {{ $app->platform }} — {{ $app->status }}</div>@endforeach</td>
<td>{{ $tenant->status }} @if($tenant->trashed()) / archived @endif</td></tr>
@empty<tr><td colspan="5">No restaurants.</td></tr>@endforelse
</tbody></table><p>{{ $tenants->links() }}</p></section>
<section class="panel"><h2>Recent privileged activity</h2><table><thead><tr><th>When</th><th>Administrator</th><th>Action</th><th>Restaurant</th></tr></thead><tbody>
@forelse($recentAudit as $log)<tr><td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $log->administrator?->email ?: 'Deleted admin' }}</td><td>{{ $log->action }}</td><td>{{ $log->tenant?->name ?: 'Platform-wide' }}</td></tr>@empty<tr><td colspan="4">No audit events recorded yet.</td></tr>@endforelse
</tbody></table><a class="btn secondary" href="{{ route('platform.audit.index') }}">View full audit log</a></section>
@endsection