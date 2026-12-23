@extends('platform.layout')
@section('title','Platform audit log')
@section('content')
<h1>Platform audit log</h1><p class="muted">Immutable append-only activity records for privileged platform operations.</p>
<section class="panel"><form method="get" class="grid"><div><label>Restaurant</label><select name="tenant_id"><option value="">All restaurants</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected(request('tenant_id')==$tenant->id)>{{ $tenant->name }}</option>@endforeach</select></div><div><label>Action contains</label><input name="action" value="{{ request('action') }}" placeholder="tenant.suspended"></div><div style="align-self:end"><button>Filter</button></div></form></section>
<section class="panel"><table><thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Tenant</th><th>Subject</th><th>Metadata</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $log->administrator?->email ?: 'Deleted admin' }}</td><td>{{ $log->action }}</td><td>{{ $log->tenant?->name ?: 'Platform-wide' }}</td><td>{{ class_basename($log->subject_type ?: '') }} #{{ $log->subject_id }}</td><td><code>{{ json_encode($log->metadata) }}</code></td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="7">No matching audit events.</td></tr>@endforelse
</tbody></table><p>{{ $logs->links() }}</p></section>
@endsection