@extends('platform.layout')
@section('title','Recover restaurant account')
@section('content')
<div class="auth"><section class="panel"><h1>Recover restaurant account</h1><p class="muted">Choose a new password. This one-time link expires after 30 minutes.</p>
<form method="post" action="{{ route('platform.invitations.recover.store',$token) }}">@csrf
<label>New password</label><input type="password" name="password" minlength="12" required autocomplete="new-password">
<label>Confirm password</label><input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
<p><button>Reset password</button></p></form></section></div>
@endsection