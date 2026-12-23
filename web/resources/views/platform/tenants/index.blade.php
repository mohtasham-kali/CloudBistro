@extends('platform.layout')
@section('title','Restaurant management')
@section('content')
<h1>Restaurant management</h1>
<p class="muted">Create and administer Cloud Bistro restaurant tenants. New restaurants begin in provisioning until activated.</p>

<div class="actions" style="justify-content:flex-end;margin:16px 0">
    <button type="button" data-modal-open="create-restaurant-modal">＋ Create restaurant</button>
</div>

<dialog class="modal" id="create-restaurant-modal">
    <div class="modal-head">
        <h2>Create restaurant</h2>
        <button type="button" class="secondary" data-modal-close>Close</button>
    </div>
    <div class="modal-body">
        <form method="post" action="{{ route('platform.tenants.store') }}">@csrf
            <div class="grid">
                <div><label>Restaurant name</label><input name="name" required maxlength="190"></div>
                <div><label>Unique slug</label><input name="slug" required maxlength="120" pattern="[A-Za-z0-9_-]+"></div>
                <div><label>Timezone</label><input name="timezone" placeholder="Asia/Karachi"></div>
                <div><label>Locale</label><input name="locale" placeholder="en"></div>
                <div><label>Owner name</label><input name="owner_name" required></div>
                <div><label>Owner email</label><input type="email" name="owner_email" required></div>
                <div><label>Owner password (minimum 12 characters)</label><input type="password" name="owner_password" minlength="12" required autocomplete="new-password"></div>
                <div><label>Confirm owner password</label><input type="password" name="owner_password_confirmation" minlength="12" required autocomplete="new-password"></div>
                <div><label>Owner 6-digit PIN</label><input type="password" name="owner_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div>
            </div>
            <p class="muted">Cloud Bistro creates the owner account immediately. Share these credentials securely with the restaurant owner; no invitation email is sent.</p>
            <div class="modal-actions">
                <button type="button" class="secondary" data-modal-close>Cancel</button>
                <button>Create restaurant &amp; owner account</button>
            </div>
        </form>
    </div>
</dialog>

<section class="panel">
    <h2>Restaurants ({{ $tenants->total() }})</h2>
    <table>
        <thead>
            <tr>
                <th>Restaurant</th>
                <th>Plan / subscription</th>
                <th>Pending payments</th>
                <th>Status</th>
                <th>Domains</th>
                <th>Apps</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($tenants as $tenant)
            <tr>
                <td>
                    <strong>{{ $tenant->name }}</strong><br>
                    <span class="muted">{{ $tenant->slug }} · #{{ $tenant->id }}</span>
                </td>
                <td>
                    {{ $tenant->assigned_plan_name ?: 'No plan assigned' }}
                    @if($tenant->currentSubscription)
                        <br><strong>{{ $tenant->currentSubscription->currency_snapshot ?: $tenant->currentSubscription->package?->currency }} {{ number_format((float)($tenant->currentSubscription->price_snapshot ?? $tenant->currentSubscription->package?->price ?? 0), 2) }}</strong> / {{ $tenant->currentSubscription->billing_period_snapshot ?: $tenant->currentSubscription->package?->billing_period }}
                        @if($tenant->currentSubscription->is_custom_assignment)<span class="muted"> · custom contract</span>@endif
                    @endif
                    <br><span class="muted">{{ $tenant->subscription_status }}@if($tenant->subscription_ends_at) · due {{ $tenant->subscription_ends_at->format('Y-m-d') }}@endif</span>
                </td>
                <td>
                    @forelse($pendingPayments->get($tenant->id, collect()) as $pending)
                        <div>{{ $pending->currency }} {{ number_format((float)$pending->amount, 2) }} <span class="muted">({{ $pending->payment_count }} request(s))</span></div>
                    @empty
                        <span class="muted">None</span>
                    @endforelse
                </td>
                <td class="status">{{ $tenant->status }} @if($tenant->trashed()) (archived) @endif</td>
                <td>{{ $tenant->domains_count }}</td>
                <td>{{ $tenant->app_installations_count }}</td>
                <td>{{ $tenant->created_at?->format('Y-m-d') }}</td>
                <td>
                    <div class="actions">
                        <a class="btn" href="{{ route('platform.tenants.show', $tenant->id) }}">View details</a>
                        <a class="btn secondary" href="{{ route('platform.tenants.administrators', $tenant->id) }}">Owners &amp; admins</a>
                        <a class="btn secondary" href="{{ route('platform.tenants.domains', $tenant->id) }}">Domains</a>
                        @if($tenant->status === 'active' && !$tenant->trashed())
                            <button type="button" class="secondary" data-modal-open="assign-plan-{{ $tenant->id }}">Assign plan</button>
                        @endif
                        <button type="button" class="secondary" data-modal-open="edit-restaurant-{{ $tenant->id }}">Edit</button>
                        @if($tenant->status === 'active' && !$tenant->trashed())
                            <form class="inline" method="post" action="{{ route('platform.tenants.suspend', $tenant->id) }}">@csrf<button class="danger">Suspend</button></form>
                        @else
                            <form class="inline" method="post" action="{{ route('platform.tenants.activate', $tenant->id) }}">@csrf<button class="success">Activate</button></form>
                        @endif
                        @if(!$tenant->trashed())
                            <form class="inline" method="post" action="{{ route('platform.tenants.archive', $tenant->id) }}" onsubmit="return confirm('Archive this restaurant? Its data will be retained.')">@csrf @method('DELETE')<button class="danger">Archive</button></form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8">No restaurants have been created.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p>{{ $tenants->links() }}</p>
</section>

@foreach($tenants as $tenant)
    @if($tenant->status === 'active' && !$tenant->trashed())
    <dialog class="modal" id="assign-plan-{{ $tenant->id }}">
        <div class="modal-head">
            <h2>Assign plan — {{ $tenant->name }}</h2>
            <button type="button" class="secondary" data-modal-close>Close</button>
        </div>
        <div class="modal-body">
            <form method="post" action="{{ route('platform.tenants.assign-plan', $tenant->id) }}" class="assign-plan-form">@csrf
                <label>Base package (used as the starting template)</label>
                <select name="package_id" required>
                    <option value="">Choose package</option>
                    @foreach($availablePackages as $package)
                        <option value="{{ $package->id }}">{{ $package->name }} — {{ $package->currency }} {{ number_format((float)$package->price, 2) }} / {{ $package->billing_period }}</option>
                    @endforeach
                </select>
                <p class="muted">Optional overrides below apply only to this restaurant. Leave them blank to inherit the selected package.</p>
                <div class="grid">
                    <div><label>Custom package name</label><input name="custom_name" maxlength="120" placeholder="e.g. Cafe Gold"></div>
                    <div><label>Custom price</label><input type="number" min="0" step="0.01" name="custom_price" placeholder="Inherit base price"></div>
                    <div><label>Custom currency (ISO)</label><input name="custom_currency" maxlength="3" pattern="[A-Z]{3}" placeholder="Inherit base currency"></div>
                    <div><label>Billing period</label><select name="custom_billing_period"><option value="">Inherit base period</option><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select></div>
                    <div><label>Custom grace days</label><input type="number" min="0" max="90" name="custom_grace_days" placeholder="Inherit base grace period"></div>
                    <div><label>Exact duration (days, optional)</label><input type="number" min="1" max="730" name="duration_days" placeholder="Use billing period"></div>
                </div>
                <label><input class="feature-override-toggle" style="width:auto" type="checkbox"> Override feature entitlements for this restaurant</label>
                <div class="grid feature-override-fields" style="opacity:.55">
                    @foreach(['branches'=>'Branches','pos'=>'Point of sale','online_orders'=>'Online orders','delivery'=>'Delivery management','kiosk'=>'Kiosk','analytics'=>'Analytics','ai_tools'=>'AI tools','custom_domain'=>'Custom domain'] as $key=>$label)
                        <div>
                            <input disabled type="hidden" name="features[{{ $key }}][enabled]" value="0">
                            <label><input disabled style="width:auto" type="checkbox" name="features[{{ $key }}][enabled]" value="1"> {{ $label }}</label>
                        </div>
                    @endforeach
                </div>
                <label>Reason (required audit note)</label>
                <input name="reason" minlength="8" maxlength="1000" required placeholder="Contract reference, negotiated price, trial grant, etc.">
                <p class="muted">This immediately activates the restaurant-specific entitlement snapshot and records a manual override. It does not create or record a payment.</p>
                <div class="modal-actions">
                    <button type="button" class="secondary" data-modal-close>Cancel</button>
                    <button>Assign plan</button>
                </div>
            </form>
        </div>
    </dialog>
    @endif

    <dialog class="modal" id="edit-restaurant-{{ $tenant->id }}">
        <div class="modal-head">
            <h2>Edit {{ $tenant->name }}</h2>
            <button type="button" class="secondary" data-modal-close>Close</button>
        </div>
        <div class="modal-body">
            <form method="post" action="{{ route('platform.tenants.update', $tenant->id) }}">@csrf @method('PUT')
                <label>Name</label><input name="name" value="{{ $tenant->name }}" required>
                <label>Slug</label><input name="slug" value="{{ $tenant->slug }}" required>
                <label>Timezone</label><input name="timezone" value="{{ $tenant->timezone }}">
                <label>Locale</label><input name="locale" value="{{ $tenant->locale }}">
                <label>Assigned plan (M3 subscription integration)</label><input name="assigned_plan_name" value="{{ $tenant->assigned_plan_name }}">
                <label>Subscription state</label>
                <select name="subscription_status">
                    @foreach(['not_configured','trialing','active','past_due','expired','suspended'] as $state)
                        <option value="{{ $state }}" @selected($tenant->subscription_status === $state)>{{ ucfirst(str_replace('_', ' ', $state)) }}</option>
                    @endforeach
                </select>
                <label>Subscription end date</label><input type="datetime-local" name="subscription_ends_at" value="{{ $tenant->subscription_ends_at?->format('Y-m-d\TH:i') }}">
                <label>App release channel</label>
                <select name="app_release_channel">
                    <option value="stable" @selected($tenant->app_release_channel === 'stable')>Stable</option>
                    <option value="beta" @selected($tenant->app_release_channel === 'beta')>Beta</option>
                </select>
                <label>Minimum app version</label><input name="minimum_app_version" value="{{ $tenant->minimum_app_version }}">
                <div class="modal-actions">
                    <button type="button" class="secondary" data-modal-close>Cancel</button>
                    <button>Save changes</button>
                </div>
            </form>
        </div>
    </dialog>
@endforeach

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.assign-plan-form').forEach(function (form) {
        const toggle = form.querySelector('.feature-override-toggle');
        const fields = form.querySelector('.feature-override-fields');
        if (!toggle || !fields) return;
        toggle.addEventListener('change', function () {
            fields.querySelectorAll('input').forEach(function (input) {
                input.disabled = !toggle.checked;
            });
            fields.style.opacity = toggle.checked ? '1' : '.55';
        });
    });
});
</script>
@endsection
