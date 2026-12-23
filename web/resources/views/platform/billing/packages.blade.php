@extends('platform.layout')
@section('title','Feature packages')
@section('content')
<h1>Feature packages</h1>
<p class="muted">Starter, Growth and Enterprise plans are available as a starting catalog. You can change pricing, billing and feature entitlements at any time.</p>
<div class="actions" style="justify-content:flex-end;margin:16px 0"><button type="button" data-modal-open="create-package-modal">＋ Create package</button></div>
<dialog class="modal" id="create-package-modal"><div class="modal-head"><h2>Create package</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.billing.packages.store') }}">@csrf
<div class="grid">
<div><label>Name</label><input name="name" required maxlength="120"></div><div><label>Slug</label><input name="slug" required pattern="[A-Za-z0-9_-]+" maxlength="120"></div>
<div><label>Price</label><input type="number" min="0" step="0.01" name="price" required></div><div><label>Currency</label><input name="currency" value="PKR" maxlength="3" pattern="[A-Z]{3}" required></div>
<div><label>Billing period</label><select name="billing_period"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select></div>
<div><label>Grace period (days)</label><input type="number" min="0" max="90" name="grace_period_days" value="7" required></div>
<div><label>Sort order</label><input type="number" min="0" name="sort_order" value="0"></div><div><label>Description</label><input name="description" maxlength="2000"></div></div>
<label><input style="width:auto" type="checkbox" name="is_active" value="1" checked> Active</label>
<h3>Entitlements</h3><div class="grid">
@foreach(['branches'=>'Branches','pos'=>'Point of sale','online_orders'=>'Online orders','delivery'=>'Delivery management','kiosk'=>'Kiosk','analytics'=>'Analytics','ai_tools'=>'AI tools','custom_domain'=>'Custom domain'] as $key=>$label)
<div><input type="hidden" name="features[{{ $loop->index }}][enabled]" value="0"><label><input style="width:auto" type="checkbox" name="features[{{ $loop->index }}][enabled]" value="1"> {{ $label }}</label><input type="hidden" name="features[{{ $loop->index }}][key]" value="{{ $key }}"><input type="hidden" name="features[{{ $loop->index }}][label]" value="{{ $label }}"></div>
@endforeach
</div><div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Create package</button></div></form></div></dialog>
<section class="panel"><h2>Packages ({{ $packages->total() }})</h2>
<table><thead><tr><th>Package</th><th>Price</th><th>Period</th><th>Enabled features</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($packages as $package)
<tr><td><strong>{{ $package->name }}</strong><br><span class="muted">{{ $package->slug }}</span><br><span class="muted">{{ $package->description }}</span></td>
<td>{{ $package->currency }} {{ number_format((float)$package->price,2) }}</td><td>{{ ucfirst($package->billing_period) }}<br><span class="muted">{{ $package->grace_period_days }} grace days</span></td>
<td>{{ $package->features->where('is_enabled',true)->pluck('label')->join(', ') ?: 'No features enabled' }}</td><td>{{ $package->is_active ? 'Active' : 'Inactive' }}</td>
<td><button type="button" class="secondary" data-modal-open="edit-package-{{ $package->id }}">Edit</button></td></tr>
@empty<tr><td colspan="6">No packages configured.</td></tr>@endforelse
</tbody></table>{{ $packages->links() }}</section>
@foreach($packages as $package)
<dialog class="modal" id="edit-package-{{ $package->id }}"><div class="modal-head"><h2>Edit {{ $package->name }}</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.billing.packages.update',$package->id) }}">@csrf @method('PUT')
<div class="grid">
<div><label>Name</label><input name="name" value="{{ $package->name }}" required></div><div><label>Slug</label><input name="slug" value="{{ $package->slug }}" required></div>
<div><label>Price</label><input type="number" min="0" step="0.01" name="price" value="{{ $package->price }}" required></div><div><label>Currency</label><input name="currency" maxlength="3" value="{{ $package->currency }}" required></div>
<div><label>Billing period</label><select name="billing_period"><option value="monthly" @selected($package->billing_period==='monthly')>Monthly</option><option value="yearly" @selected($package->billing_period==='yearly')>Yearly</option></select></div>
<div><label>Grace days</label><input type="number" min="0" max="90" name="grace_period_days" value="{{ $package->grace_period_days }}" required></div>
<div><label>Description</label><input name="description" value="{{ $package->description }}"></div><div><label>Sort order</label><input type="number" min="0" name="sort_order" value="{{ $package->sort_order }}"></div></div>
<label><input style="width:auto" type="checkbox" name="is_active" value="1" @checked($package->is_active)> Active</label>
<h3>Entitlements</h3><div class="grid">
@foreach(['branches'=>'Branches','pos'=>'Point of sale','online_orders'=>'Online orders','delivery'=>'Delivery management','kiosk'=>'Kiosk','analytics'=>'Analytics','ai_tools'=>'AI tools','custom_domain'=>'Custom domain'] as $key=>$label)
@php($existing=$package->features->firstWhere('feature_key',$key))
<div><input type="hidden" name="features[{{ $loop->index }}][enabled]" value="0"><label><input style="width:auto" type="checkbox" name="features[{{ $loop->index }}][enabled]" value="1" @checked($existing?->is_enabled)> {{ $label }}</label><input type="hidden" name="features[{{ $loop->index }}][key]" value="{{ $key }}"><input type="hidden" name="features[{{ $loop->index }}][label]" value="{{ $label }}"></div>
@endforeach
</div><div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Save package</button></div></form></div></dialog>
@endforeach
@endsection