@extends('platform.layout')
@section('title','Platform license')
@section('content')
<h1>Platform license</h1>
<p class="muted">The application license and API key are platform-wide credentials. Restaurant administrators cannot view or change them.</p>
<section class="panel">
<form method="post" action="{{ route('platform.license.update') }}">@csrf @method('PUT')
<label for="license_key">License key</label>
<input id="license_key" name="license_key" type="password" autocomplete="new-password" required>
@error('license_key')<p class="error">{{ $message }}</p>@enderror
<p><button>Update platform license</button></p>
</form>
</section>
@endsection
