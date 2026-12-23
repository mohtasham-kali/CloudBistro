@extends('platform.layout')
@section('title','Mobile Build Manager')
@section('content')
<h1>Mobile Build Manager</h1>
<p class="muted">Generate tenant-specific Customer, Delivery and Kiosk releases. Builds run on the isolated Cloud Bistro build runner, never inside a web request. Release artifacts stay in private storage.</p>
<div class="actions" style="justify-content:flex-end;margin:16px 0"><button type="button" data-modal-open="generate-release-modal">＋ Generate release</button></div>
<dialog class="modal" id="generate-release-modal"><div class="modal-head"><h2>Generate release</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.builds.store') }}" enctype="multipart/form-data">@csrf
<div class="grid">
<div><label>Restaurant</label><select id="build-tenant" name="tenant_id" required><option value="">Choose restaurant</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->name }} ({{ $tenant->slug }})</option>@endforeach</select></div>
<div><label>Application</label><select name="app_type" required><option value="all">All three apps</option><option value="customer">Customer</option><option value="delivery">Delivery</option><option value="kiosk">Kiosk</option></select></div>
<div><label>Target platform</label><select name="platform" required><option value="android">Android (APK/AAB)</option><option value="ios">iOS (IPA — macOS + signing required)</option></select></div>
<div><label>Version</label><input name="version" value="1.0.0" required></div>
<div><label>Build number</label><input type="number" name="build_number" value="1" min="1" required></div>
<div><label>API base URL (auto-selected)</label><input id="build-api-base-url" type="url" name="api_base_url" readonly required><small class="muted">Uses the central API origin; the build's registered installation ID binds requests to this restaurant.</small></div>
<div><label>App display name</label><input name="display_name" placeholder="Restaurant name" maxlength="80" required></div>
<div><label>Base application ID</label><input name="application_id" placeholder="com.cloudbistro.restaurant" required></div>
<div><label>Active primary brand color</label><div style="display:flex;align-items:center;gap:10px"><span id="build-primary-swatch" style="display:inline-block;width:34px;height:34px;border:1px solid #cbd5e1;border-radius:8px;background:#FF006B"></span><input id="build-primary-color" name="primary_color" value="#FF006B" readonly aria-label="Active primary brand color"></div><small class="muted">Loaded from the restaurant theme. Update restaurant branding first to change this value.</small></div>
<div><label>Restaurant app logo (PNG/JPG/WebP)</label><input type="file" name="app_logo" accept="image/png,image/jpeg,image/webp"></div>
<div><label>App splash image (PNG/JPG/WebP)</label><input type="file" name="splash_image" accept="image/png,image/jpeg,image/webp"></div>
</div><p class="muted">For “All three apps”, the runner appends .customer, .delivery and .kiosk to the base application ID. Preserve tenant #1's existing IDs through its migration-specific configuration.</p>
<div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Queue build</button></div></form></div></dialog>

<section class="panel">
<h2>Firebase project and native app configuration</h2>
<p class="muted">Upload the Firebase native client configuration for each restaurant app and platform. Android uses google-services.json; iOS uses GoogleService-Info.plist. Files are encrypted at rest and injected only into that tenant's isolated build. Firebase service-account private keys are not required for compiling native apps.</p>
<div class="actions" style="justify-content:flex-end;margin:12px 0"><button type="button" data-modal-open="firebase-config-modal">＋ Add Firebase configuration</button></div>
<dialog class="modal" id="firebase-config-modal"><div class="modal-head"><h2>Firebase native configuration</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.builds.firebase.store') }}" enctype="multipart/form-data">@csrf
<div class="grid">
<div><label>Restaurant</label><select name="tenant_id" required><option value="">Choose restaurant</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->name }} ({{ $tenant->slug }})</option>@endforeach</select></div>
<div><label>Application</label><select name="app_type" required><option value="customer">Customer</option><option value="delivery">Delivery</option><option value="kiosk">Kiosk</option></select></div>
<div><label>Platform</label><select name="platform" required><option value="android">Android</option><option value="ios">iOS</option></select></div>
<div><label>Application / bundle ID</label><input name="application_identifier" placeholder="com.restaurant.customer" required></div>
<div><label>Firebase native config file</label><input type="file" name="firebase_config" accept=".json,.plist" required></div>
</div><div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Save encrypted configuration</button></div></form></div></dialog>
<table><thead><tr><th>Restaurant</th><th>App</th><th>Platform</th><th>Firebase App ID</th><th>Project</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($firebaseRegistrations as $registration)<tr><td>{{ $registration->tenant?->name ?? 'Deleted tenant' }}</td><td>{{ ucfirst($registration->app_type) }}</td><td>{{ strtoupper($registration->platform) }}</td><td>{{ $registration->firebase_app_id }}</td><td>{{ data_get($registration->configuration,'projectId','—') }}</td><td>{{ $registration->status }}</td><td>@if($registration->status==='registered')<form method="post" action="{{ route('platform.builds.firebase.remove',$registration->id) }}">@csrf @method('DELETE')<button class="danger">Remove config</button></form>@endif</td></tr>@empty<tr><td colspan="7">No Firebase app configurations have been added.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Encrypted signing vault</h2>
<p class="muted">Signing files and passwords are encrypted in the database. Upload one set per restaurant/app/platform. Revocation clears the encrypted payload. Never send signing files through chat or commit them to Git.</p>
<div class="actions" style="justify-content:flex-end;margin:12px 0"><button type="button" data-modal-open="signing-credential-modal">＋ Add signing credential</button></div>
<dialog class="modal" id="signing-credential-modal"><div class="modal-head"><h2>Add signing credential</h2><button type="button" class="secondary" data-modal-close>Close</button></div><div class="modal-body">
<form method="post" action="{{ route('platform.builds.signing.store') }}" enctype="multipart/form-data">@csrf
<div class="grid">
<div><label>Restaurant</label><select name="tenant_id" required><option value="">Choose restaurant</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->name }}</option>@endforeach</select></div>
<div><label>Application</label><select name="app_type" required><option value="customer">Customer</option><option value="delivery">Delivery</option><option value="kiosk">Kiosk</option></select></div>
<div><label>Signing material</label><select name="credential_type" required><option value="android_keystore">Android keystore (.jks/.keystore)</option><option value="ios_certificate">iOS distribution certificate (.p12)</option><option value="ios_profile">iOS provisioning profile (.mobileprovision)</option></select></div>
<div><label>Credential file</label><input type="file" name="credential_file" required></div>
<div><label>Store / P12 password</label><input type="password" name="credential_password" autocomplete="new-password"></div>
<div><label>Android key alias</label><input name="key_alias"></div>
<div><label>Android key password</label><input type="password" name="key_password" autocomplete="new-password"></div>
<div><label>Certificate fingerprint (optional)</label><input name="fingerprint"></div>
<div><label>Expiry (optional)</label><input type="datetime-local" name="expires_at"></div>
</div><div class="modal-actions"><button type="button" class="secondary" data-modal-close>Cancel</button><button>Encrypt and save</button></div></form></div></dialog>
<table><thead><tr><th>Restaurant</th><th>App / platform</th><th>Material</th><th>Status</th><th>Expires</th><th></th></tr></thead><tbody>
@forelse($credentials as $credential)<tr><td>{{ $credential->tenant?->name ?? 'Deleted tenant' }}</td><td>{{ ucfirst($credential->app_type) }} / {{ strtoupper($credential->platform) }}</td><td>{{ $credential->credential_type }}</td><td>{{ $credential->status }}</td><td>{{ $credential->expires_at?->format('Y-m-d') ?? '—' }}</td><td>@if($credential->status==='active')<form method="post" action="{{ route('platform.builds.signing.revoke',$credential->id) }}">@csrf @method('DELETE')<button class="danger">Revoke</button></form>@endif</td></tr>@empty<tr><td colspan="6">No signing material stored.</td></tr>@endforelse
</tbody></table>
</section>

<section class="panel">
<h2>Per-app version and update policy</h2>
<p class="muted">Set a minimum supported version independently for each restaurant app and platform. Older clients are marked for mandatory update by the version policy API.</p>
<table><thead><tr><th>Restaurant / app</th><th>Platform / identifier</th><th>Minimum version</th><th>Release channel</th><th>Save</th></tr></thead><tbody>
@forelse($identities as $identity)<tr><td>{{ $identity->tenant?->name }} / {{ ucfirst($identity->app_type) }}</td><td>{{ strtoupper($identity->platform) }}<br><span class="muted">{{ $identity->application_identifier }}</span></td><td colspan="3">
<form method="post" action="{{ route('platform.builds.version-policy.update') }}">@csrf @method('PUT')
<input type="hidden" name="tenant_id" value="{{ $identity->tenant_id }}"><input type="hidden" name="app_type" value="{{ $identity->app_type }}"><input type="hidden" name="platform" value="{{ $identity->platform }}">
<div class="grid"><div><label>Minimum version</label><input name="minimum_version" value="{{ $identity->minimum_version }}" placeholder="e.g. 1.2.0"></div><div><label>Channel</label><select name="release_channel"><option value="stable" @selected($identity->release_channel==='stable')>Stable</option><option value="beta" @selected($identity->release_channel==='beta')>Beta</option></select></div><div style="align-self:end"><button>Save policy</button></div></div>
</form></td></tr>@empty<tr><td colspan="5">Build an app once to create its identity and configure its update policy.</td></tr>@endforelse
</tbody></table>
</section>
<section class="panel"><h2>Build history</h2><table><thead><tr><th>Restaurant / App</th><th>Target</th><th>Version</th><th>Status</th><th>Artifact</th><th>Activity</th></tr></thead><tbody>
@forelse($builds as $build)<tr><td><strong>{{ $build->tenant?->name ?? 'Deleted tenant' }}</strong><br><span class="muted">{{ $build->app_type }} · {{ $build->public_id }}</span></td><td>{{ strtoupper($build->platform) }}</td><td>{{ $build->version }} ({{ $build->build_number }})</td><td class="status">{{ $build->status }}<br>@if($build->failure_reason)<span class="muted">{{ $build->failure_reason }}</span>@endif</td><td>@if($build->hasVerifiedArtifact())<a class="btn" href="{{ route('platform.builds.download',$build->public_id) }}">Download</a><br><span class="muted">{{ number_format($build->artifact_size / 1048576,2) }} MB<br>SHA-256: {{ $build->artifact_sha256 }}</span>@else<span class="muted">Not available</span>@endif</td><td><span class="muted">Requested {{ $build->created_at->format('Y-m-d H:i') }}<br>Started {{ $build->started_at?->format('Y-m-d H:i') ?? '—' }}<br>Finished {{ $build->completed_at?->format('Y-m-d H:i') ?? '—' }}</span>
@if($build->runner_job_id && preg_match('/^github-actions-(\\d+)-\\d+$/', $build->runner_job_id, $runMatch))
<br><a href="https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/{{ $runMatch[1] }}" target="_blank" rel="noopener noreferrer">Open GitHub Actions run</a>
@endif
@if($build->hasVerifiedArtifact())<details><summary>Record manual publication</summary><form method="post" action="{{ route('platform.builds.publish',$build->public_id) }}">@csrf<label>Channel</label><select name="publication_channel"><option value="google_play">Google Play</option><option value="apple_app_store">Apple App Store</option><option value="private">Private distribution</option><option value="other">Other</option></select><label>Store / release URL (optional)</label><input type="url" name="publication_url"><p><button>Record publication</button></p></form></details>@endif
@if($build->build_log)<details><summary>Build log</summary><pre style="white-space:pre-wrap;max-width:520px;overflow:auto">{{ $build->build_log }}</pre></details>@endif
</td></tr>@empty<tr><td colspan="6">No build jobs yet.</td></tr>@endforelse
</tbody></table><p>{{ $builds->links() }}</p></section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaults = @json($tenantBuildDefaults);
    const tenant = document.getElementById('build-tenant');
    const api = document.getElementById('build-api-base-url');
    const color = document.getElementById('build-primary-color');
    const swatch = document.getElementById('build-primary-swatch');
    const update = function () {
        const selected = defaults[tenant.value] || null;
        api.value = selected ? selected.api_base_url : '';
        color.value = selected ? selected.primary_color : '#FF006B';
        swatch.style.backgroundColor = color.value;
    };
    tenant.addEventListener('change', update);
    update();
});
</script>
@endsection
