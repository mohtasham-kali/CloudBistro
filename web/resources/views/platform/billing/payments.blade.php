@extends('platform.layout')
@section('title','Subscription payments')
@section('content')
<h1>Subscription payment review</h1><p class="muted">Review uploaded receipts and verify the transaction in the merchant/bank channel before approving. Uploading proof is not automatic payment verification.</p>
<section class="panel"><form method="get" class="grid"><div><label>Status</label><select name="status"><option value="">All</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div style="align-self:end"><button>Filter</button></div></form>
<table><thead><tr><th>Restaurant / Plan</th><th>Payment</th><th>Proof</th><th>Review</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td><strong>{{ $payment->tenant->name }}</strong><br>{{ $payment->subscription->package_name_snapshot ?: $payment->subscription->package->name }}</td><td>{{ $payment->currency }} {{ number_format((float)$payment->amount,2) }}<br>{{ $payment->payment_channel }} · {{ $payment->transaction_reference }}<br><span class="muted">Paid {{ $payment->paid_at->format('Y-m-d') }} · submitted {{ $payment->created_at->format('Y-m-d H:i') }}</span></td><td><a href="{{ route('platform.billing.payments.proof',$payment) }}">View private proof</a></td><td><strong>{{ ucfirst($payment->status) }}</strong>@if($payment->status==='pending')
<form method="post" action="{{ route('platform.billing.payments.approve',$payment) }}" style="margin:8px 0">@csrf<button class="success">Approve & activate</button></form>
<form method="post" action="{{ route('platform.billing.payments.reject',$payment) }}">@csrf<label>Rejection reason</label><input name="reason" required minlength="5" maxlength="1000"><button class="danger">Reject</button></form>
@elseif($payment->rejection_reason)<p class="muted">{{ $payment->rejection_reason }}</p>@endif</td></tr>
@empty<tr><td colspan="4">No payment submissions found.</td></tr>@endforelse
</tbody></table>{{ $payments->links() }}</section>
@endsection