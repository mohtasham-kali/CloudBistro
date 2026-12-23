@extends('platform.layout')
@section('title','Platform-wide settings')
@section('content')
<h1>Platform-wide settings</h1><p class="muted">These controls are available only to Super Admins and are not part of restaurant operational settings.</p>
<section class="panel"><form method="post" action="{{ route('platform.settings.update') }}">@csrf @method('PUT')
@foreach($definitions as $key=>$definition)
<label>{{ $definition['label'] }}</label>
@if($definition['type']==='boolean')
<label><input style="width:auto" type="checkbox" name="{{ $key }}" value="1" @checked((bool)($settings[$key]->value ?? false))> Enabled</label>
@elseif($definition['type']==='in:stable,beta')
<select name="{{ $key }}"><option value="stable" @selected(($settings[$key]->value ?? 'stable')==='stable')>Stable</option><option value="beta" @selected(($settings[$key]->value ?? 'stable')==='beta')>Beta</option></select>
@elseif($key==='payment_instructions')
<textarea name="{{ $key }}" rows="4" maxlength="2000">{{ $settings[$key]->value ?? '' }}</textarea>
@else
<input name="{{ $key }}" value="{{ $settings[$key]->value ?? '' }}" @if($definition['type']==='email') type="email" @else type="text" @endif>
@endif
@endforeach
<p><button>Save platform settings</button></p></form></section>
<section class="panel">
<h2>Mobile artifact storage</h2>
<p class="muted">Build artifacts are stored privately on this VPS by default. Configure AWS S3 later and switch the driver when ready; new builds will automatically use S3. Existing VPS artifacts remain on the VPS and stay downloadable.</p>
<form method="post" action="{{ route('platform.settings.mobile-storage.update') }}">@csrf @method('PUT')
<label>Storage driver</label><select name="mobile_storage_driver"><option value="local" @selected(($storage['driver'] ?? 'local')==='local')>VPS local storage (current default)</option><option value="s3" @selected(($storage['driver'] ?? 'local')==='s3')>AWS S3 (enable after credentials are configured)</option></select>
<div class="grid">
<div><label>AWS bucket</label><input name="mobile_s3_bucket" value="{{ $storage['bucket'] ?? '' }}" placeholder="cloudbistro-artifacts"></div>
<div><label>AWS region</label><input name="mobile_s3_region" value="{{ $storage['region'] ?? '' }}" placeholder="ap-south-1"></div>
<div><label>Private object prefix</label><input name="mobile_s3_root" value="{{ $storage['root'] ?? 'cloudbistro' }}" placeholder="cloudbistro"></div>
<div><label>AWS access key ID</label><input type="password" name="mobile_s3_access_key" autocomplete="new-password" placeholder="{{ !empty($storage['access_key_configured']) ? 'Saved — leave blank to retain' : 'Enter access key ID' }}"></div>
<div><label>AWS secret access key</label><input type="password" name="mobile_s3_secret_key" autocomplete="new-password" placeholder="{{ !empty($storage['secret_configured']) ? 'Saved — leave blank to retain' : 'Enter secret access key' }}"></div>
</div><p class="muted">Credentials are encrypted before storage and never displayed again. The platform validates that all required fields exist before allowing S3 to be selected.</p>
<p><button>Save storage configuration</button></p></form>
</section>
@endsection