@extends('platform.layout')
@section('title', $tenant->name.' · Restaurant details')
@section('content')
<p><a class="btn secondary" href="{{ route('platform.tenants.index') }}">← All restaurants</a></p>
<h1>{{ $tenant->name }}</h1>
<p class="muted">{{ $tenant->slug }} · Tenant #{{ $tenant->id }} · Created {{ $tenant->created_at?->format('Y-m-d H:i') }} · {{ $tenant->status }} @if($tenant->trashed()) · Archived @endif</p>
<div class="actions">
<a class="btn secondary" href="{{ route('platform.tenants.administrators',$tenant->id) }}">Owners & administrators</a>
<a class="btn secondary" href="{{ route('platform.tenants.domains',$tenant->id) }}">Manage domains</a>
<a class="btn secondary" href="{{ route('platform.builds.index') }}">Mobile Build Manager</a>
<a class="btn secondary" href="{{ route('platform.tenants.index') }}">Assign / customize package</a>
</div>

<section class="panel">
<h2>Restaurant overview</h2>
<div class="grid">
<div><span class="muted">Status</span><h3>{{ ucfirst($tenant->status) }}</h3></div>
<div><span class="muted">Current plan</span><h3>{{ $tenant->assigned_plan_name ?: 'No package' }}</h3></div>
<div><span class="muted">Subscription state</span><h3>{{ ucfirst(str_replace('_',' ',$tenant->subscription_status)) }}</h3></div>
<div><span class="muted">Subscription end</span><h3>{{ $tenant->subscription_ends_at?->format('Y-m-d') ?? '—' }}</h3></div>
<div><span class="muted">Domains</span><h3>{{ $tenant->domains->count() }}</h3></div>
<div><span class="muted">App installations</span><h3>{{ $tenant->appInstallations->count() }}</h3></div>
<div><span class="muted">Build jobs</span><h3>{{ $builds->count() }}</h3></div>
<div><span class="muted">Pending proof requests</span><h3>{{ $payments->where('status','pending')->count() }}</h3></div>
</div>
<p><strong>Timezone:</strong> {{ $tenant->timezone ?: '—' }} &nbsp; <strong>Locale:</strong> {{ $tenant->locale ?: '—' }} &nbsp; <strong>Release channel:</strong> {{ $tenant->app_release_channel }}</p>
</section>

<section class="panel">
<h2>Package and entitlement history</h2>
@forelse($subscriptions as $subscription)
<div style="border:1px solid #e5e9f0;border-radius:9px;padding:14px;margin:12px 0">
<div class="actions" style="justify-content:space-between"><strong>{{ $subscription->package_name_snapshot ?: $subscription->package?->name ?: 'Subscription' }}</strong><span class="status">{{ $subscription->status }}</span></div>
<p><strong>{{ $subscription->currency_snapshot ?: $subscription->package?->currency }} {{ number_format((float)($subscription->price_snapshot ?? $subscription->package?->price ?? 0),2) }}</strong> / {{ $subscription->billing_period_snapshot ?: $subscription->package?->billing_period }} @if($subscription->is_custom_assignment)<span class="muted"> · Custom negotiated package</span>@endif</p>
<p class="muted">Start {{ $subscription->starts_at?->format('Y-m-d') ?? '—' }} · End {{ $subscription->ends_at?->format('Y-m-d') ?? '—' }} · Grace until {{ $subscription->grace_ends_at?->format('Y-m-d') ?? '—' }}</p>
<details><summary>Feature snapshot</summary><div class="grid">@foreach(($subscription->feature_snapshot ?? []) as $feature=>$config)<div><strong>{{ ucfirst(str_replace('_',' ',$feature)) }}</strong><br><span class="muted">{{ !empty($config['enabled']) ? 'Enabled' : 'Disabled' }} @if(!empty($config['limits'])) · {{ json_encode($config['limits']) }} @endif</span></div>@endforeach</div></details>
</div>
@empty<p class="muted">No subscription assignments recorded.</p>@endforelse
</section>

<section class="panel">
<h2>Billing and due amounts</h2>
@if($pendingByCurrency->isEmpty())<p class="muted">No pending payment proof requests.</p>@else
<div class="grid">@foreach($pendingByCurrency as $currency=>$amount)<div><span class="muted">Pending {{ $currency }}</span><h2>{{ $currency }} {{ number_format($amount,2) }}</h2></div>@endforeach</div>
@endif
<table><thead><tr><th>Date paid</th><th>Amount</th><th>Channel / reference</th><th>Status</th><th>Reviewed</th><th>Reason</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->paid_at?->format('Y-m-d') ?? $payment->created_at->format('Y-m-d') }}</td><td>{{ $payment->currency }} {{ number_format((float)$payment->amount,2) }}</td><td>{{ $payment->payment_channel }}<br><span class="muted">{{ $payment->transaction_reference ?: '—' }}</span></td><td>{{ $payment->status }}</td><td>{{ $payment->reviewer?->name ?? '—' }}<br><span class="muted">{{ $payment->reviewed_at?->format('Y-m-d') ?? '' }}</span></td><td>{{ $payment->rejection_reason ?: '—' }}</td></tr>@empty<tr><td colspan="6">No payment history.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Domains and restaurant URLs</h2>
<table><thead><tr><th>URL / domain</th><th>Type</th><th>Status</th><th>Primary</th><th>Verified</th></tr></thead><tbody>
@forelse($tenant->domains as $domain)<tr><td><a href="https://{{ $domain->domain }}" target="_blank" rel="noopener noreferrer">{{ $domain->domain }}</a></td><td>{{ $domain->domain_type }}</td><td>{{ $domain->status }}</td><td>{{ $domain->is_primary ? 'Yes' : 'No' }}</td><td>{{ $domain->verified_at?->format('Y-m-d') ?? '—' }}</td></tr>@empty<tr><td colspan="5">No domains configured.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Mobile apps and Firebase</h2>
<table><thead><tr><th>App</th><th>Platform</th><th>Application ID</th><th>Firebase</th><th>Installation</th><th>Minimum version</th></tr></thead><tbody>
@forelse($identities as $identity)<tr><td>{{ ucfirst($identity->app_type) }}</td><td>{{ strtoupper($identity->platform) }}</td><td>{{ $identity->application_identifier }}</td><td>{{ $identity->firebase_enabled ? 'Configured' : 'Not configured' }}<br><span class="muted">{{ $identity->firebaseRegistration?->firebase_app_id ?? '' }}</span></td><td>{{ $tenant->appInstallations->first(fn ($app) => $app->app_type === $identity->app_type && $app->platform === $identity->platform)?->status ?? '—' }}</td><td>{{ $identity->minimum_version ?: '—' }}</td></tr>@empty<tr><td colspan="6">No app identities configured yet.</td></tr>@endforelse
</tbody></table>
<p class="muted">Firebase native configuration files are encrypted. Manage uploads and replacements from the Mobile Build Manager.</p>
<table><thead><tr><th>App</th><th>Platform</th><th>Firebase project</th><th>Firebase app ID</th><th>Status</th></tr></thead><tbody>
@forelse($firebaseRegistrations as $registration)<tr><td>{{ ucfirst($registration->app_type) }}</td><td>{{ strtoupper($registration->platform) }}</td><td>{{ data_get($registration->configuration,'projectId','—') }}</td><td>{{ $registration->firebase_app_id }}</td><td>{{ $registration->status }}</td></tr>@empty<tr><td colspan="5">No Firebase registration.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Mobile builds and artifacts</h2>
<table><thead><tr><th>App / platform</th><th>Version</th><th>Status</th><th>Artifact</th><th>Dates</th><th>Publication</th></tr></thead><tbody>
@forelse($builds as $build)<tr><td>{{ ucfirst($build->app_type) }} / {{ strtoupper($build->platform) }}</td><td>{{ $build->version }} ({{ $build->build_number }})</td><td>{{ $build->status }}<br><span class="muted">{{ $build->failure_reason }}</span></td><td>@if($build->hasVerifiedArtifact())<a class="btn" href="{{ route('platform.builds.download',$build->public_id) }}">Download {{ $build->artifact_name }}</a><br><span class="muted">{{ number_format($build->artifact_size/1048576,2) }} MB · SHA-256 {{ $build->artifact_sha256 }}</span>@else<span class="muted">Not available</span>@endif</td><td class="muted">Requested {{ $build->created_at->format('Y-m-d H:i') }}<br>Started {{ $build->started_at?->format('Y-m-d H:i') ?? '—' }}<br>Finished {{ $build->completed_at?->format('Y-m-d H:i') ?? '—' }}</td><td>{{ $build->publication_channel ?: 'Not published' }}<br>@if($build->publication_url)<a href="{{ $build->publication_url }}" target="_blank" rel="noopener noreferrer">Open release URL</a>@endif</td></tr>@empty<tr><td colspan="6">No mobile build history.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Signing credential inventory</h2>
<p class="muted">Only credential metadata is displayed. Private signing payloads and passwords are never shown.</p>
<table><thead><tr><th>App / platform</th><th>Credential</th><th>Status</th><th>Fingerprint</th><th>Expiry</th></tr></thead><tbody>
@forelse($signingCredentials as $credential)<tr><td>{{ ucfirst($credential->app_type) }} / {{ strtoupper($credential->platform) }}</td><td>{{ $credential->credential_type }}</td><td>{{ $credential->status }}</td><td>{{ $credential->fingerprint ?: '—' }}</td><td>{{ $credential->expires_at?->format('Y-m-d') ?? '—' }}</td></tr>@empty<tr><td colspan="5">No signing credentials uploaded.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Platform audit history</h2>
<table><thead><tr><th>When</th><th>Action</th><th>Administrator</th><th>Details</th></tr></thead><tbody>
@forelse($auditLogs as $log)<tr><td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $log->action }}</td><td>{{ $log->administrator?->name ?? 'System' }}</td><td><details><summary>View metadata</summary><pre style="white-space:pre-wrap">{{ json_encode($log->metadata,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre></details></td></tr>@empty<tr><td colspan="4">No audit history.</td></tr>@endforelse
</tbody></table>
</section>
@endsection
