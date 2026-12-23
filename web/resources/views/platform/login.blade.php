@extends('platform.layout')
@section('title','Super Admin sign in')
@section('content')
<div class="auth"><div class="panel" style="padding:34px;border-radius:16px">
<div style="display:flex;align-items:center;gap:12px;margin-bottom:24px"><img src="{{ asset('images/platform-logo.png') }}" alt="Cloud Bistro" style="width:48px;height:48px;object-fit:contain"><div><strong style="font-size:19px">Cloud Bistro</strong><div class="muted">Platform control center</div></div></div>
<h1>Super Admin sign in</h1><p class="muted">This is the platform control plane. Restaurant accounts must use the restaurant login.</p>
<form method="post" action="{{ route('platform.login.admin.store') }}">@csrf
<label>Email address</label><input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
<label>Password</label><input type="password" name="password" autocomplete="current-password" required>
<label style="display:flex;align-items:center;gap:8px"><input style="width:auto" type="checkbox" name="remember" value="1"> Remember me</label>
<p><button type="submit" style="width:100%;padding:12px">Sign in securely</button></p></form>
<p class="muted" style="text-align:center;margin-top:18px"><a href="/" style="color:#e83e70">← Back to Cloud Bistro</a></p>
</div></div>
@endsection