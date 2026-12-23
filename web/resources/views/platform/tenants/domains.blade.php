@extends('platform.layout')
@section('title','Restaurant domains')
@section('content')
<h1>Domains — {{ $tenant->name }}</h1>
<p class="muted">Only verified domains resolve storefront traffic. Platform subdomains are managed by Cloud Bistro.</p>
<section class="panel" style="margin-top:16px">
<h2>Tenant landing page URL</h2>
@if($primaryLandingDomain)
    <p>The tenant website is published on its verified primary domain:</p>
    <p><a href="https://{{ $primaryLandingDomain->domain }}" target="_blank" rel="noopener noreferrer"><strong>https://{{ $primaryLandingDomain->domain }}</strong></a></p>
@else
    <p class="muted">Not published yet. Add and verify a domain, then choose “Make primary”. Until then, the tenant storefront is not served from the shared Cloud Bistro domain.</p>
@endif
</section>
<div class="actions" style="justify-content:flex-end;margin:16px 0"><button type="button" data-modal-open="platform-subdomain-modal">＋ Provision subdomain</button><button type="button" class="secondary" data-modal-open="custom-domain-modal">＋ Add custom domain</button></div>
<dialog class="modal" id="platform-subdomain-modal"><div class="modal-head"><h2>Provision platform subdomain</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.tenants.domains.subdomain',$tenant->id) }}">@csrf<p>Root domain: <strong>{{ config('tenancy.root_domain') ?: 'Not configured' }}</strong></p><button @disabled(!config('tenancy.root_domain'))>Provision {{ $tenant->slug }}.{{ config('tenancy.root_domain') ?: 'your-domain' }}</button></form></div></dialog>
<dialog class="modal" id="custom-domain-modal"><div class="modal-head"><h2>Add custom domain</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body"><form method="post" action="{{ route('platform.tenants.domains.custom.store',$tenant->id) }}">@csrf
<label>Domain (no scheme or path)</label><input name="domain" required maxlength="253" placeholder="www.example.com"><div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Add domain</button></div></form></div></dialog>
@if(session('domain_verification')) @php($v=session('domain_verification'))
<section class="panel"><h2>DNS verification</h2><p>Add this TXT record. The token is shown only once.</p>
<table><tbody><tr><th>Name</th><td><code>_cloudbistro-verification.{{ $v['domain'] }}</code></td></tr><tr><th>Type</th><td>TXT</td></tr><tr><th>Value</th><td><code>cloudbistro-verification={{ $v['token'] }}</code></td></tr></tbody></table></section>
@endif
<section class="panel"><h2>Registered domains</h2><table><thead><tr><th>Domain</th><th>Type</th><th>Status</th><th>Primary</th><th>Actions</th></tr></thead><tbody>
@forelse($domains as $domain)<tr><td>{{ $domain->domain }}</td><td>{{ str_replace('_',' ',$domain->domain_type) }}</td><td class="status">{{ $domain->status }}</td><td>{{ $domain->is_primary?'Yes':'No' }}</td><td><div class="actions">
@if($domain->domain_type===\App\Models\TenantDomain::TYPE_CUSTOM && in_array($domain->status,['pending','failed'],true))<form method="post" action="{{ route('platform.tenants.domains.verify',[$tenant->id,$domain->id]) }}">@csrf<button>Verify DNS</button></form>@endif
@if($domain->status==='verified'&&!$domain->is_primary)<form method="post" action="{{ route('platform.tenants.domains.primary',[$tenant->id,$domain->id]) }}">@csrf<button class="secondary">Make primary</button></form>@endif
@if($domain->status!=='disabled')<form method="post" action="{{ route('platform.tenants.domains.disable',[$tenant->id,$domain->id]) }}">@csrf<button class="danger">Disable</button></form>@endif
</div></td></tr>@empty<tr><td colspan="5">No domains registered.</td></tr>@endforelse
</tbody></table></section>
@if($reassignableDomains->isNotEmpty())<section class="panel"><h2>Reassign disabled domain</h2><p class="muted">A new DNS proof is mandatory after reassignment.</p>
@foreach($reassignableDomains as $domain)<form method="post" action="{{ route('platform.tenants.domains.reassign',[$tenant->id,$domain->id]) }}" class="actions" style="margin:10px 0">@csrf<span>{{ $domain->domain }} (tenant #{{ $domain->tenant_id }})</span><button class="secondary">Reassign</button></form>@endforeach
</section>@endif
<p><a class="btn secondary" href="{{ route('platform.tenants.index') }}">Back to restaurants</a></p>
@endsection