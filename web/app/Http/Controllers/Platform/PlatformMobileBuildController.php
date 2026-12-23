<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Jobs\DispatchTenantMobileBuild;
use App\Models\Tenant;
use App\Models\ThemeSetting;
use App\Models\TenantMobileBuild;
use App\Models\TenantMobileAppIdentity;
use App\Models\TenantAppRegistration;
use App\Models\TenantAppInstallation;
use App\Models\PlatformSetting;
use App\Support\Platform\PlatformAudit;
use App\Support\Platform\MobileBuildStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class PlatformMobileBuildController extends Controller
{
    public function index()
    {
        $tenants = Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->orderBy('name')->get(['id', 'name', 'slug', 'public_id']);
        $tenantBuildDefaults = $tenants->mapWithKeys(function (Tenant $tenant): array {
            $color = $this->resolveTenantPrimaryColor($tenant);
            return [$tenant->id => [
                'api_base_url' => rtrim((string) config('app.url'), '/'),
                'primary_color' => $color,
            ]];
        });
        $builds = TenantMobileBuild::with('tenant:id,name,slug')->latest()->paginate(30);
        $credentials = \App\Models\TenantMobileSigningCredential::with('tenant:id,name')->latest('updated_at')->get();
        $identities = TenantMobileAppIdentity::with('tenant:id,name')->orderBy('tenant_id')->orderBy('app_type')->get();
        $firebaseRegistrations = TenantAppRegistration::with('tenant:id,name')->latest('updated_at')->get();

        return view('platform.builds.index', compact('tenants', 'builds', 'credentials', 'identities', 'tenantBuildDefaults', 'firebaseRegistrations'));
    }

    public function store(Request $request, PlatformAudit $audit)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'app_type' => ['required', 'in:customer,delivery,kiosk,all'],
            'platform' => ['required', 'in:android,ios'],
            'version' => ['required', 'string', 'max:40', 'regex:/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/'],
            'build_number' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'api_base_url' => ['required', 'url', 'regex:/^https:\\/\\//i', 'max:2048'],
            'display_name' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .&\'()-]*$/'],
            'application_id' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'app_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'splash_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        $tenant = Tenant::query()->findOrFail($data['tenant_id']);
        abort_unless($tenant->isActive(), 422, 'Only active restaurants can generate builds.');

        // Mobile API calls remain centrally hosted and are tenant-bound by the
        // opaque public tenant identifier. Never accept a browser-selected origin.
        $platformOrigin = rtrim((string) config('app.url'), '/');
        abort_unless(filter_var($platformOrigin, FILTER_VALIDATE_URL) && str_starts_with($platformOrigin, 'https://'), 503,
            'The platform APP_URL must be a valid HTTPS URL before mobile builds can be generated.');
        $resolvedApiBaseUrl = $platformOrigin;

        // Resolve the active tenant brand on the server rather than trusting
        // a manually submitted color from the Build Manager form.
        $resolvedPrimaryColor = $this->resolveTenantPrimaryColor($tenant);
        $types = $data['app_type'] === 'all' ? ['customer', 'delivery', 'kiosk'] : [$data['app_type']];
        $identifiers = [];
        foreach ($types as $type) {
            $existingIdentity = TenantMobileAppIdentity::query()->where('tenant_id', $tenant->id)->where('app_type', $type)->where('platform', $data['platform'])->first();
            $identifier = $tenant->id === 1 && $existingIdentity
                ? $existingIdentity->application_identifier
                : (count($types) === 3 ? $data['application_id'].'.'.$type : $data['application_id']);
            $conflict = TenantMobileAppIdentity::query()
                ->where('platform', $data['platform'])
                ->where('application_identifier', $identifier)
                ->where('tenant_id', '!=', $tenant->id)
                ->exists();
            abort_unless(!$conflict, 422, 'This application identifier is already assigned to another restaurant.');
            $latestBuildNumber = (int) TenantMobileBuild::query()
                ->where('tenant_id', $tenant->id)
                ->where('app_type', $type)
                ->where('platform', $data['platform'])
                ->max('build_number');
            abort_if((int) $data['build_number'] <= $latestBuildNumber, 422,
                'Build number must be greater than the latest build number for each selected restaurant app and platform.');
            $identifiers[$type] = $identifier;
        }

        $created = [];
        foreach ($types as $type) {
            $identifier = $identifiers[$type];
            $existingIdentity = TenantMobileAppIdentity::query()
                ->where('tenant_id', $tenant->id)->where('app_type', $type)->where('platform', $data['platform'])->first();
            $displayName = $data['display_name'].' '.ucfirst($type);
            $currentDriver = MobileBuildStorage::driver();
            $currentRoot = $currentDriver === 's3'
                ? (trim((string) (PlatformSetting::where('key', 'mobile_s3_root')->first()?->value ?: 'cloudbistro'), '/'))
                : '';
            $branding = array_merge($existingIdentity?->branding ?? [], [
                'primary_color' => $resolvedPrimaryColor,
            ]);
            if (!isset($branding['storage_disk'])) {
                $branding['storage_disk'] = $currentDriver;
                $branding['storage_root'] = $currentRoot;
            }
            $disk = MobileBuildStorage::diskFor($currentDriver, $currentRoot);
            foreach (['app_logo' => 'logo', 'splash_image' => 'splash'] as $field => $assetType) {
                if ($request->hasFile($field)) {
                    $asset = $request->file($field);
                    $extension = strtolower($asset->getClientOriginalExtension());
                    $assetPath = 'tenant-branding/'.$tenant->id.'/'.$type.'/'.$assetType.'/'.Str::uuid().'.'.$extension;
                    $storedPath = $disk->putFileAs(dirname($assetPath), $asset, basename($assetPath));
                    abort_unless($storedPath !== false, 500, 'Unable to store tenant app branding asset privately.');
                    $disk->setVisibility($assetPath, 'private');
                    $branding[$assetType.'_path'] = $assetPath;
                    $branding[$assetType.'_storage_disk'] = $currentDriver;
                    $branding[$assetType.'_storage_root'] = $currentRoot;
                }
            }
            $identity = TenantMobileAppIdentity::updateOrCreate(
                ['tenant_id' => $tenant->id, 'app_type' => $type, 'platform' => $data['platform']],
                [
                    'application_identifier' => $identifier,
                    'display_name' => $displayName,
                    'api_base_url' => $resolvedApiBaseUrl,
                    'branding' => $branding,
                ]
            );
            $firebaseRegistration = TenantAppRegistration::query()
                ->where('tenant_id', $tenant->id)
                ->where('app_type', $type)
                ->where('platform', $data['platform'])
                ->where('status', TenantAppRegistration::STATUS_REGISTERED)
                ->first();
            if ($identity->firebase_enabled) {
                abort_unless($firebaseRegistration && is_array($firebaseRegistration->configuration)
                    && filled($firebaseRegistration->configuration['configFileContents'] ?? null), 422,
                    'Firebase is enabled for this app but its tenant-owned native configuration is missing.');
            }
            $installation = TenantAppInstallation::firstOrCreate(
                ['tenant_id' => $tenant->id, 'app_type' => $type, 'platform' => $data['platform']],
                ['bundle_identifier' => $identifier, 'status' => TenantAppInstallation::STATUS_PENDING]
            );
            abort_if($installation->status === TenantAppInstallation::STATUS_REVOKED, 409, 'This app installation is revoked. Reactivate it before generating a new release.');
            if ($installation->bundle_identifier !== $identifier) {
                $installation->update(['bundle_identifier' => $identifier, 'status' => TenantAppInstallation::STATUS_PENDING]);
            }

            $snapshot = [
                'tenant' => ['id' => $tenant->id, 'public_id' => $tenant->public_id, 'slug' => $tenant->slug, 'installation_id' => $installation->public_id],
                'app' => ['type' => $type, 'display_name' => $identity->display_name, 'application_id' => $identity->application_identifier],
                'api' => ['base_url' => $identity->api_base_url],
                'branding' => $identity->branding,
                'artifact' => [
                    'disk' => $currentDriver,
                    'root' => $currentRoot,
                ],
                'firebase' => ['enabled' => $identity->firebase_enabled, 'configuration' => $identity->firebase_enabled ? $firebaseRegistration->configuration : null],
                'release' => ['version' => $data['version'], 'build_number' => (int) $data['build_number'], 'channel' => $identity->release_channel],
            ];

            $build = TenantMobileBuild::create([
                'tenant_id' => $tenant->id,
                'requested_by_platform_admin_id' => $request->user('platform_admin')->id,
                'app_type' => $type,
                'platform' => $data['platform'],
                'status' => TenantMobileBuild::STATUS_QUEUED,
                'version' => $data['version'],
                'build_number' => (int) $data['build_number'],
                'configuration_snapshot' => $snapshot,
            ]);
            DispatchTenantMobileBuild::dispatch($build->id)->onConnection('database')->onQueue('mobile-builds');
            $audit->record('mobile_build.requested', $build, [
                'app_type' => $type, 'platform' => $data['platform'],
                'version' => $data['version'], 'build_number' => (int) $data['build_number'],
            ], $tenant->id);
            $created[] = $build->public_id;
        }

        return redirect()->route('platform.builds.index')->with('status', count($created).' build job(s) queued.');
    }

    public function download(string $publicId, PlatformAudit $audit)
    {
        $build = TenantMobileBuild::where('public_id', $publicId)->firstOrFail();
        abort_unless($build->hasVerifiedArtifact(), 404);
        $disk = MobileBuildStorage::diskFor($build->artifact_disk ?: 'local', data_get($build->configuration_snapshot, 'artifact.root'));
        abort_unless($disk->exists($build->artifact_path), 404, 'Release artifact is not available.');

        $stream = $disk->readStream($build->artifact_path);
        abort_unless(is_resource($stream), 404);
        $hash = hash_init('sha256');
        hash_update_stream($hash, $stream);
        $actualHash = hash_final($hash);
        fclose($stream);
        abort_unless(hash_equals((string) $build->artifact_sha256, $actualHash), 409, 'Artifact checksum verification failed.');
        abort_unless($disk->size($build->artifact_path) === (int) $build->artifact_size, 409, 'Artifact size verification failed.');

        $build->update(['downloaded_at' => now()]);
        $audit->record('mobile_build.downloaded', $build, ['sha256' => $actualHash], $build->tenant_id);

        return response()->streamDownload(function () use ($disk, $build): void {
            $handle = $disk->readStream($build->artifact_path);
            if (is_resource($handle)) {
                fpassthru($handle);
                fclose($handle);
            }
        }, $build->artifact_name ?: basename($build->artifact_path));
    }

    public function publish(Request $request, string $publicId, PlatformAudit $audit)
    {
        $data = $request->validate([
            'publication_channel' => ['required', 'in:google_play,apple_app_store,private,other'],
            'publication_url' => ['nullable', 'url', 'regex:/^https:\\/\\//i', 'max:2048'],
            'published_at' => ['nullable', 'date'],
        ]);
        $build = TenantMobileBuild::where('public_id', $publicId)->firstOrFail();
        abort_unless($build->hasVerifiedArtifact(), 409, 'Only a completed build can be recorded as published.');
        $identity = TenantMobileAppIdentity::query()
            ->where('tenant_id', $build->tenant_id)
            ->where('app_type', $build->app_type)
            ->where('platform', $build->platform)
            ->first();
        $isMinimumRelease = $identity?->minimum_version
            && version_compare($build->version, $identity->minimum_version, '>=');
        abort_if(($isMinimumRelease || in_array($data['publication_channel'], ['google_play', 'apple_app_store'], true))
            && empty($data['publication_url']), 422,
            'A published release URL is required for store releases and versions enforcing the minimum supported version.');
        $build->update([
            'published_at' => $data['published_at'] ?? now(),
            'publication_channel' => $data['publication_channel'],
            'publication_url' => $data['publication_url'] ?? null,
        ]);
        $audit->record('mobile_build.publication_recorded', $build, [
            'channel' => $data['publication_channel'], 'url' => $data['publication_url'] ?? null,
        ], $build->tenant_id);

        return back()->with('status', 'Manual publication details recorded. Store API verification was not performed.');
    }

    public function updateVersionPolicy(Request $request, PlatformAudit $audit)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'app_type' => ['required', 'in:customer,delivery,kiosk'],
            'platform' => ['required', 'in:android,ios'],
            'minimum_version' => ['nullable', 'string', 'max:40', 'regex:/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/'],
            'release_channel' => ['required', 'in:stable,beta'],
        ]);
        $identity = TenantMobileAppIdentity::query()
            ->where('tenant_id', $data['tenant_id'])
            ->where('app_type', $data['app_type'])
            ->where('platform', $data['platform'])
            ->firstOrFail();
        if (!empty($data['minimum_version'])) {
            $latestPublished = TenantMobileBuild::query()
                ->where('tenant_id', $identity->tenant_id)
                ->where('app_type', $identity->app_type)
                ->where('platform', $identity->platform)
                ->where('status', TenantMobileBuild::STATUS_SUCCEEDED)
                ->where('configuration_snapshot->release->channel', $data['release_channel'])
                ->whereNotNull('published_at')
                ->whereNotNull('publication_url')
                ->latest('published_at')
                ->first();
            if (!$latestPublished || version_compare($data['minimum_version'], $latestPublished->version, '>')) {
                throw ValidationException::withMessages([
                    'minimum_version' => 'Minimum version cannot exceed the latest manually published release with an update URL.',
                ]);
            }
        }

        $identity->update([
            'minimum_version' => $data['minimum_version'] ?? null,
            'release_channel' => $data['release_channel'],
        ]);
        $audit->record('mobile_app.version_policy_updated', $identity, [
            'app_type' => $identity->app_type,
            'platform' => $identity->platform,
            'minimum_version' => $identity->minimum_version,
            'release_channel' => $identity->release_channel,
        ], (int) $identity->tenant_id);

        return back()->with('status', 'Per-app version policy saved.');
    }

    public function versionPolicy(Request $request, string $appType, string $platform)
    {
        abort_unless(in_array($appType, ['customer', 'delivery', 'kiosk'], true), 404);
        abort_unless(in_array($platform, ['android', 'ios'], true), 404);
        $tenant = $request->attributes->get('tenant');
        abort_unless($tenant instanceof Tenant && $tenant->isActive(), 404);
        $installationId = (string) $request->header('X-Tenant-Installation', '');
        abort_if($installationId === '', 401, 'Tenant app installation identity is required.');
        $installation = TenantAppInstallation::query()
            ->where('public_id', $installationId)
            ->where('tenant_id', $tenant->id)
            ->where('app_type', $appType)
            ->where('platform', $platform)
            ->where('status', TenantAppInstallation::STATUS_ACTIVE)
            ->firstOrFail();
        $installation->update(['last_seen_at' => now()]);

        $identity = TenantMobileAppIdentity::query()->where('tenant_id', $tenant->id)->where('app_type', $appType)->where('platform', $platform)->first();
        $releaseChannel = $identity?->release_channel ?: $tenant->app_release_channel ?: 'stable';
        $latest = TenantMobileBuild::query()
            ->where('tenant_id', $tenant->id)
            ->where('app_type', $appType)
            ->where('platform', $platform)
            ->where('status', TenantMobileBuild::STATUS_SUCCEEDED)
            ->where('configuration_snapshot->release->channel', $releaseChannel)
            ->whereNotNull('artifact_sha256')
            ->whereNotNull('published_at')
            ->whereNotNull('publication_url')
            ->latest('published_at')
            ->first();

        $request->validate(['current_version' => ['nullable', 'string', 'max:40', 'regex:/^\d+\.\d+\.\d+(?:[-+][A-Za-z0-9.-]+)?$/']]);
        $currentVersion = (string) $request->query('current_version', '0.0.0');
        $minimumVersion = (string) ($identity?->minimum_version ?: $tenant->minimum_app_version ?: '0.0.0');
        $latestVersion = $latest?->version;
        $mandatory = $latest !== null
            && version_compare((string) $latestVersion, $minimumVersion, '>=')
            && version_compare($currentVersion, $minimumVersion, '<');
        $recommended = $latestVersion !== null && version_compare($currentVersion, $latestVersion, '<');

        return response()->json([
            'data' => [
                'app_type' => $appType,
                'platform' => $platform,
                'current_version' => $currentVersion,
                'minimum_version' => $minimumVersion,
                'latest_version' => $latestVersion,
                'mandatory_update' => $mandatory,
                'recommended_update' => $recommended,
                'release_url' => $latest?->published_at ? $latest->publication_url : null,
                'release_channel' => $releaseChannel,
            ],
        ]);
    }

    public function storeFirebaseConfiguration(Request $request, PlatformAudit $audit)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'app_type' => ['required', 'in:customer,delivery,kiosk'],
            'platform' => ['required', 'in:android,ios'],
            'application_identifier' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/'],
            'firebase_config' => ['required', 'file', 'max:2048'],
        ]);
        $tenant = Tenant::findOrFail($data['tenant_id']);
        abort_unless($tenant->isActive(), 422, 'Activate the restaurant before configuring its Firebase app.');
        $identifierConflict = TenantAppRegistration::query()
            ->where('platform', $data['platform'])
            ->where('application_identifier', $data['application_identifier'])
            ->where('tenant_id', '!=', $tenant->id)
            ->exists();
        abort_if($identifierConflict, 422, 'This Firebase application identifier is already registered to another restaurant.');
        $file = $request->file('firebase_config');
        $extension = strtolower($file->getClientOriginalExtension());
        $expectedExtension = $data['platform'] === 'android' ? 'json' : 'plist';
        abort_unless($extension === $expectedExtension, 422, 'Choose the Firebase native config file for the selected platform.');
        $contents = file_get_contents($file->getRealPath());
        if ($data['platform'] === 'android') {
            $parsed = json_decode($contents, true);
            $matchingClient = collect(data_get($parsed, 'client', []))->first(
                fn ($client) => data_get($client, 'client_info.android_client_info.package_name') === $data['application_identifier']
            );
            abort_unless(is_array($parsed) && filled(data_get($parsed, 'project_info.project_id'))
                && $matchingClient && filled(data_get($matchingClient, 'client_info.mobilesdk_app_id')), 422,
                'The Android Firebase config must contain a client matching the exact application ID entered above.');
            $projectId = data_get($parsed, 'project_info.project_id');
            $firebaseAppId = data_get($matchingClient, 'client_info.mobilesdk_app_id');
        } else {
            abort_unless(str_contains($contents, 'PLIST_VERSION') && str_contains($contents, 'GOOGLE_APP_ID') && str_contains($contents, 'PROJECT_ID'), 422,
                'The iOS GoogleService-Info.plist file is not a valid Firebase app configuration.');
            preg_match('/<key>PROJECT_ID<\/key>\s*<string>([^<]+)<\/string>/', $contents, $projectMatch);
            preg_match('/<key>GOOGLE_APP_ID<\/key>\s*<string>([^<]+)<\/string>/', $contents, $appMatch);
            preg_match('/<key>BUNDLE_ID<\/key>\s*<string>([^<]+)<\/string>/', $contents, $bundleMatch);
            abort_unless(!empty($projectMatch[1]) && !empty($appMatch[1]) && ($bundleMatch[1] ?? null) === $data['application_identifier'], 422,
                'The iOS Firebase plist must contain the exact bundle ID entered above, plus its project and app IDs.');
            $projectId = $projectMatch[1];
            $firebaseAppId = $appMatch[1];
        }

        $registration = TenantAppRegistration::updateOrCreate(
            ['tenant_id' => $tenant->id, 'app_type' => $data['app_type'], 'platform' => $data['platform']],
            [
                'application_identifier' => $data['application_identifier'],
                'firebase_app_id' => $firebaseAppId,
                'status' => TenantAppRegistration::STATUS_REGISTERED,
                'configuration' => ['configFileContents' => base64_encode($contents), 'projectId' => $projectId, 'filename' => basename($file->getClientOriginalName())],
                'registered_at' => now(),
                'last_verified_at' => now(),
            ]
        );
        $identity = TenantMobileAppIdentity::updateOrCreate(
            ['tenant_id' => $tenant->id, 'app_type' => $data['app_type'], 'platform' => $data['platform']],
            [
                'application_identifier' => $data['application_identifier'],
                'display_name' => $tenant->name.' '.ucfirst($data['app_type']),
                'api_base_url' => rtrim((string) config('app.url'), '/'),
                'firebase_enabled' => true,
                'firebase_registration_id' => $registration->id,
            ]
        );
        $audit->record('mobile_firebase.configuration_saved', $registration, [
            'project_id' => $projectId,
            'firebase_app_id' => $firebaseAppId,
            'app_type' => $data['app_type'],
            'platform' => $data['platform'],
            'application_identifier' => $data['application_identifier'],
        ], $tenant->id);

        return back()->with('status', 'Firebase native app configuration encrypted and linked to this restaurant app.');
    }

    public function removeFirebaseConfiguration(int $registrationId, PlatformAudit $audit)
    {
        $registration = TenantAppRegistration::findOrFail($registrationId);
        $registration->update(['status' => TenantAppRegistration::STATUS_NEEDS_CONFIGURATION, 'configuration' => null]);
        TenantMobileAppIdentity::where('firebase_registration_id', $registration->id)->update([
            'firebase_enabled' => false,
            'firebase_registration_id' => null,
        ]);
        $audit->record('mobile_firebase.configuration_removed', $registration, [
            'app_type' => $registration->app_type,
            'platform' => $registration->platform,
        ], $registration->tenant_id);

        return back()->with('status', 'Firebase configuration removed. Future builds will not include Firebase until configured again.');
    }

    public function storeSigningCredential(Request $request, PlatformAudit $audit)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'app_type' => ['required', 'in:customer,delivery,kiosk'],
            'credential_type' => ['required', 'in:android_keystore,ios_certificate,ios_profile'],
            'credential_file' => ['required', 'file', 'max:8192'],
            'credential_password' => ['nullable', 'string', 'max:255'],
            'key_alias' => ['nullable', 'string', 'max:190'],
            'key_password' => ['nullable', 'string', 'max:255'],
            'fingerprint' => ['nullable', 'string', 'max:190'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $type = $data['credential_type'];
        $extension = strtolower($request->file('credential_file')->getClientOriginalExtension());
        $allowed = match ($type) {
            'android_keystore' => ['jks', 'keystore'],
            'ios_certificate' => ['p12'],
            'ios_profile' => ['mobileprovision'],
        };
        abort_unless(in_array($extension, $allowed, true), 422, 'Credential file type does not match the selected signing material.');
        if ($type !== 'ios_profile') {
            abort_if(empty($data['credential_password']), 422, 'A password is required for this signing material.');
        }
        if ($type === 'android_keystore') {
            abort_if(empty($data['key_alias']) || empty($data['key_password']), 422, 'Android keystore alias and key password are required.');
        }

        $tenant = Tenant::query()->findOrFail($data['tenant_id']);
        $platform = str_starts_with($type, 'android_') ? 'android' : 'ios';
        $file = $request->file('credential_file');
        $payload = [
            'filename' => basename($file->getClientOriginalName()),
            'content_base64' => base64_encode(file_get_contents($file->getRealPath())),
            'credential_password' => $data['credential_password'] ?? null,
            'key_alias' => $data['key_alias'] ?? null,
            'key_password' => $data['key_password'] ?? null,
        ];

        $credential = \App\Models\TenantMobileSigningCredential::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'app_type' => $data['app_type'],
                'platform' => $platform,
                'credential_type' => $type,
            ],
            [
                'encrypted_payload' => $payload,
                'fingerprint' => $data['fingerprint'] ?? null,
                'status' => 'active',
                'expires_at' => $data['expires_at'] ?? null,
                'uploaded_by_platform_admin_id' => $request->user('platform_admin')->id,
                'rotated_at' => now(),
            ]
        );

        $audit->record('mobile_signing_credential.rotated', $credential, [
            'app_type' => $credential->app_type,
            'platform' => $credential->platform,
            'credential_type' => $credential->credential_type,
            'fingerprint' => $credential->fingerprint,
        ], $tenant->id);

        return back()->with('status', 'Signing material encrypted and saved. The secret payload is never shown in the Build Manager.');
    }

    public function revokeSigningCredential(int $credentialId, PlatformAudit $audit)
    {
        $credential = \App\Models\TenantMobileSigningCredential::findOrFail($credentialId);
        $credential->update(['status' => 'revoked', 'encrypted_payload' => null]);
        $audit->record('mobile_signing_credential.revoked', $credential, [
            'app_type' => $credential->app_type,
            'platform' => $credential->platform,
            'credential_type' => $credential->credential_type,
        ], $credential->tenant_id);

        return back()->with('status', 'Signing material revoked.');
    }

    public function githubBuildPayload(Request $request)
    {
        $secret = (string) config('services.github_actions_build.secret');
        abort_if($secret === '', 503, 'GitHub Actions build authentication is not configured.');
        $timestamp = (string) $request->header('X-CloudBistro-Timestamp', '');
        $signature = (string) $request->header('X-CloudBistro-Signature', '');
        abort_unless(ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300, 401);
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        abort_unless($signature !== '' && hash_equals($expected, $signature), 401);

        $data = $request->validate(['build_id' => ['required', 'uuid']]);
        $build = TenantMobileBuild::with('tenant')->where('public_id', $data['build_id'])->firstOrFail();
        abort_unless($build->tenant && $build->tenant->isActive(), 409, 'Restaurant tenant is no longer active.');
        abort_unless(in_array($build->status, [TenantMobileBuild::STATUS_RUNNING, TenantMobileBuild::STATUS_QUEUED], true), 409,
            'This build is not available for GitHub Actions execution.');

        $required = $build->platform === 'android'
            ? ['android_keystore']
            : ['ios_certificate', 'ios_profile'];
        $credentials = \App\Models\TenantMobileSigningCredential::query()
            ->where('tenant_id', $build->tenant_id)
            ->where('app_type', $build->app_type)
            ->where('platform', $build->platform)
            ->where('status', 'active')
            ->get()
            ->filter(fn ($credential) => $credential->isUsable())
            ->keyBy('credential_type');

        $signing = [];
        foreach ($required as $type) {
            abort_unless($credentials->has($type) && is_array($credentials[$type]->encrypted_payload), 422,
                'Required release signing material is missing, revoked or expired.');
            $signing[$type] = $credentials[$type]->encrypted_payload;
        }

        $snapshot = $build->configuration_snapshot;
        $artifactDriver = (string) data_get($snapshot, 'artifact.disk', 'local');
        $artifactRoot = (string) data_get($snapshot, 'artifact.root', '');
        $s3Bucket = null;
        $s3Region = null;
        if ($artifactDriver === 's3') {
            $s3Bucket = (string) (PlatformSetting::where('key', 'mobile_s3_bucket')->first()?->value ?: config('filesystems.disks.s3.bucket'));
            $s3Region = (string) (PlatformSetting::where('key', 'mobile_s3_region')->first()?->value ?: config('filesystems.disks.s3.region'));
            $artifactRoot = $artifactRoot !== ''
                ? $artifactRoot
                : (string) (PlatformSetting::where('key', 'mobile_s3_root')->first()?->value ?: 'cloudbistro');
            abort_unless(MobileBuildStorage::isConfiguredFor('s3') && $s3Bucket !== '' && $s3Region !== '', 503,
                'GitHub Actions S3 release storage is not configured.');
        }

        $assets = [];
        foreach (['logo_path' => 'logo', 'splash_path' => 'splash'] as $key => $name) {
            $path = data_get($snapshot, 'branding.'.$key);
            $assetDiskName = data_get($snapshot, 'branding.'.$name.'_storage_disk', data_get($snapshot, 'branding.storage_disk', 'local'));
            $assetRoot = data_get($snapshot, 'branding.'.$name.'_storage_root', data_get($snapshot, 'branding.storage_root'));
            if (is_string($path) && $path !== '') {
                $assetDisk = MobileBuildStorage::diskFor($assetDiskName, $assetRoot);
                if ($assetDisk->exists($path)) {
                    $contents = $assetDisk->get($path);
                    $assets[$name] = [
                        'filename' => basename($path),
                        'content_base64' => base64_encode($contents),
                    ];
                }
            }
        }

        $extension = $build->platform === 'ios' ? 'ipa' : 'zip';
        $safeVersion = preg_replace('/[^A-Za-z0-9.-]/', '-', $build->version);
        $artifactName = $build->app_type.'-'.$build->platform.'-'.$safeVersion.'-'.$build->build_number.'.'.$extension;
        $artifactPath = 'build-artifacts/'.$build->tenant_id.'/'.$build->public_id.'/'.$artifactName;

        return response()->json([
            'build_id' => $build->public_id,
            'tenant' => [
                'id' => $build->tenant_id,
                'name' => $build->tenant->name,
                'slug' => $build->tenant->slug,
            ],
            'app_type' => $build->app_type,
            'platform' => $build->platform,
            'version' => $build->version,
            'build_number' => $build->build_number,
            'configuration' => $snapshot,
            'signing_material' => $signing,
            'branding_assets' => $assets,
            'artifact' => [
                'name' => $artifactName,
                'path' => $artifactPath,
                'driver' => $artifactDriver,
                'bucket' => $s3Bucket,
                'region' => $s3Region,
                'root' => $artifactDriver === 's3' ? trim($artifactRoot, '/') : '',
                'upload_url' => route('platform.builds.artifact-upload.api'),
            ],
            'callback_url' => route('platform.builds.runner-callback.api'),
        ]);
    }

    public function uploadRunnerArtifact(Request $request)
    {
        $secret = (string) config('services.github_actions_build.secret');
        abort_if($secret === '', 503, 'Build runner callback is not configured.');
        $timestamp = (string) $request->header('X-CloudBistro-Timestamp', '');
        $signature = (string) $request->header('X-CloudBistro-Signature', '');
        $buildId = (string) $request->input('build_id', '');
        $sha256 = strtolower((string) $request->header('X-CloudBistro-Artifact-SHA256', ''));
        abort_unless(ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300, 401);
        abort_unless(preg_match('/^[a-f0-9]{64}$/', $sha256), 400, 'Artifact checksum header is invalid.');
        $expected = hash_hmac('sha256', $timestamp.'.'.$buildId.'.'.$sha256, $secret);
        abort_unless($signature !== '' && hash_equals($expected, $signature), 401);

        $data = $request->validate([
            'build_id' => ['required', 'uuid'],
            'artifact' => ['required', 'file', 'max:524288'],
        ]);
        $build = TenantMobileBuild::where('public_id', $data['build_id'])->firstOrFail();
        abort_unless(in_array($build->status, [TenantMobileBuild::STATUS_RUNNING, TenantMobileBuild::STATUS_QUEUED], true), 409);
        $expectedPath = 'build-artifacts/'.$build->tenant_id.'/'.$build->public_id.'/';
        $extension = $build->platform === 'ios' ? 'ipa' : 'zip';
        $path = $expectedPath.$build->app_type.'-'.$build->platform.'-'.preg_replace('/[^A-Za-z0-9.-]/', '-', $build->version).'-'.$build->build_number.'.'.$extension;
        $file = $request->file('artifact');
        $actual = hash_file('sha256', $file->getRealPath());
        abort_unless(hash_equals($sha256, $actual), 422, 'Uploaded artifact checksum mismatch.');
        $artifactDriver = (string) data_get($build->configuration_snapshot, 'artifact.disk', 'local');
        $disk = MobileBuildStorage::diskFor($artifactDriver, data_get($build->configuration_snapshot, 'artifact.root'));
        $stored = $disk->putFileAs(dirname($path), $file, basename($path), ['visibility' => 'private']);
        abort_unless($stored !== false, 500, 'Unable to store release artifact.');
        $disk->setVisibility($path, 'private');
        abort_unless($disk->size($path) === (int) $file->getSize(), 500, 'Stored artifact size verification failed.');

        return response()->json([
            'artifact_path' => $path,
            'artifact_name' => basename($path),
            'artifact_sha256' => $actual,
            'artifact_size' => (int) $file->getSize(),
            'storage_driver' => $artifactDriver,
        ]);
    }

    public function runnerCallback(Request $request, PlatformAudit $audit)
    {
        $secret = (string) config('services.github_actions_build.secret');
        abort_if($secret === '', 503, 'Build runner callback is not configured.');
        $timestamp = (string) $request->header('X-CloudBistro-Timestamp', '');
        $signature = (string) $request->header('X-CloudBistro-Signature', '');
        abort_unless(ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= 300, 401);
        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        abort_unless($signature !== '' && hash_equals($expected, $signature), 401);

        $data = $request->validate([
            'build_id' => ['required', 'uuid'],
            'status' => ['required', 'in:running,succeeded,failed,blocked'],
            'runner_job_id' => ['nullable', 'string', 'max:190'],
            'log' => ['nullable', 'string', 'max:100000'],
            'failure_reason' => ['nullable', 'string', 'max:2000'],
            'artifact_path' => ['nullable', 'string', 'max:500'],
            'artifact_name' => ['nullable', 'string', 'max:190'],
            'artifact_sha256' => ['nullable', 'regex:/^[a-f0-9]{64}$/i'],
            'artifact_size' => ['nullable', 'integer', 'min:1'],
        ]);
        $build = TenantMobileBuild::where('public_id', $data['build_id'])->firstOrFail();
        if (in_array($build->status, [TenantMobileBuild::STATUS_SUCCEEDED, TenantMobileBuild::STATUS_FAILED, TenantMobileBuild::STATUS_BLOCKED], true)) {
            abort_unless($build->status === $data['status'], 409, 'A terminal build state is immutable.');
            return response()->json(['accepted' => true, 'duplicate' => true]);
        }

        $updates = [
            'status' => $data['status'],
            'runner_job_id' => $data['runner_job_id'] ?? $build->runner_job_id,
            'build_log' => isset($data['log']) ? mb_substr($data['log'], 0, 100000) : $build->build_log,
            'failure_reason' => $data['failure_reason'] ?? null,
        ];

        if ($data['status'] === 'succeeded') {
            foreach (['artifact_path', 'artifact_name', 'artifact_sha256', 'artifact_size'] as $field) {
                abort_unless(!empty($data[$field]), 422, 'Successful builds must include complete artifact metadata.');
            }
            $expectedPrefix = 'build-artifacts/'.$build->tenant_id.'/'.$build->public_id.'/';
            abort_unless(str_starts_with($data['artifact_path'], $expectedPrefix)
                && preg_match('/^[A-Za-z0-9._\/-]+$/', $data['artifact_path'])
                && !str_contains($data['artifact_path'], '/../'), 422, 'Artifact path is outside this tenant build namespace.');
            $disk = MobileBuildStorage::diskFor(
                data_get($build->configuration_snapshot, 'artifact.disk', 'local'),
                data_get($build->configuration_snapshot, 'artifact.root')
            );
            abort_unless($disk->exists($data['artifact_path']), 422, 'Runner artifact has not been uploaded to private storage.');
            abort_unless($disk->getVisibility($data['artifact_path']) === 'private', 422, 'Release artifacts must remain private.');
            abort_unless($disk->size($data['artifact_path']) === (int) $data['artifact_size'], 422, 'Artifact size does not match runner metadata.');
            $artifactStream = $disk->readStream($data['artifact_path']);
            abort_unless(is_resource($artifactStream), 422, 'Artifact cannot be read from private storage.');
            $artifactHash = hash_init('sha256');
            hash_update_stream($artifactHash, $artifactStream);
            $actualArtifactHash = hash_final($artifactHash);
            fclose($artifactStream);
            abort_unless(hash_equals(strtolower($data['artifact_sha256']), $actualArtifactHash), 422, 'Artifact SHA-256 does not match runner metadata.');
            $updates += [
                'artifact_path' => $data['artifact_path'],
                'artifact_disk' => data_get($build->configuration_snapshot, 'artifact.disk', 'local'),
                'artifact_name' => basename($data['artifact_name']),
                'artifact_sha256' => strtolower($data['artifact_sha256']),
                'artifact_size' => (int) $data['artifact_size'],
                'completed_at' => now(),
            ];
        } elseif (in_array($data['status'], ['failed', 'blocked'], true)) {
            $updates['completed_at'] = now();
        } elseif ($data['status'] === 'running') {
            $updates['started_at'] = $build->started_at ?? now();
        }
        $build->update($updates);
        if ($data['status'] === 'succeeded') {
            TenantAppInstallation::query()
                ->where('tenant_id', $build->tenant_id)
                ->where('app_type', $build->app_type)
                ->where('platform', $build->platform)
                ->where('bundle_identifier', data_get($build->configuration_snapshot, 'app.application_id'))
                ->update(['status' => TenantAppInstallation::STATUS_ACTIVE]);
        }
        $audit->record('mobile_build.'.$data['status'], $build, [
            'app_type' => $build->app_type,
            'platform' => $build->platform,
            'artifact_sha256' => $build->artifact_sha256,
            'artifact_size' => $build->artifact_size,
        ], $build->tenant_id);

        return response()->json(['accepted' => true]);
    }

    private function resolveTenantPrimaryColor(Tenant $tenant): string
    {
        $raw = ThemeSetting::query()
            ->where('key', 'theme_primary_color')
            ->where('settingable_type', $tenant->getMorphClass())
            ->where('settingable_id', $tenant->getKey())
            ->value('payload');

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $color = is_string($decoded) ? $decoded : (is_string($raw) ? $raw : null);

        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color)
            ? strtoupper($color)
            : '#FF006B';
    }
}
