@extends('platform.layout')
@section('title','Accept restaurant invitation')
@section('content')
<div class="auth"><section class="panel"><h1>Accept invitation</h1><p class="muted">You are joining {{ $invitation->tenant->name }} as {{ $invitation->role }}. Set a password of at least 12 characters.</p>
<form method="post" action="{{ route('platform.invitations.accept.store',$token) }}">@csrf
<label>Password</label><input type="password" name="password" minlength="12" required autocomplete="new-password">
<label>Confirm password</label><input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
<p><button>Accept invitation</button></p></form></section></div>
@endsection