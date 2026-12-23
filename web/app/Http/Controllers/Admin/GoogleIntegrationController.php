<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\Status;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Spatie\Permission\PermissionRegistrar;
use App\Models\TenantGoogleIntegration;
use App\Models\TenantAppRegistration;
use App\Models\TenantMobileAppIdentity;
use App\Services\Platform\GoogleFirebaseService;
use Google\Client as GoogleClient;
use Google\Service\Oauth2;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleIntegrationController extends Controller
{
    private const SCOPES = [
        'openid',
        'email',
        'https://www.googleapis.com/auth/userinfo.email',
        'https://www.googleapis.com/auth/cloud-platform',
        'https://www.googleapis.com/auth/firebase.readonly',
    ];

    public function authorize(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        abort_unless($tenant && $request->user(), 403);

        $client = $this->client();
        $state = Str::random(64);
        Cache::put($this->stateKey($state), [
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
        ], now()->addMinutes(10));

        $client->setState($state);
        $client->setScopes(self::SCOPES);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return response()->json(['authorization_url' => $client->createAuthUrl()]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $context = $state !== '' ? Cache::pull($this->stateKey($state)) : null;

        if (!is_array($context) || empty($context['tenant_id']) || empty($context['user_id'])) {
            throw new HttpException(400, 'Google authorization state is invalid or expired.');
        }

        $tenantId = (int) $context['tenant_id'];
        $tenant = Tenant::query()->find($tenantId);
        abort_unless($tenant, 403, 'The restaurant is no longer available.');

        $tenantContext = app(TenantContext::class);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $tenantContext->set($tenant);
        $permissionRegistrar->setPermissionsTeamId($tenantId);
        try {
            $actor = User::withoutGlobalScopes()
                ->whereKey($context['user_id'])
                ->where('tenant_id', $tenantId)
                ->where('status', Status::ACTIVE)
                ->first();

            abort_unless($actor && $actor->hasPermissionTo('setting'), 403,
                'The restaurant administrator no longer has integration-management permission.');
        } finally {
            $permissionRegistrar->setPermissionsTeamId(null);
            $tenantContext->clear();
        }

        if ($request->filled('error')) {
            return $this->resultRedirect('failed');
        }

        $code = (string) $request->query('code', '');
        abort_if($code === '', 400, 'Google did not return an authorization code.');

        $client = $this->client();
        $tokens = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($tokens['error']) || empty($tokens['access_token'])) {
            report(new \RuntimeException('Google OAuth token exchange failed: '.($tokens['error_description'] ?? $tokens['error'] ?? 'unknown error')));
            return $this->resultRedirect('failed');
        }

        $client->setAccessToken($tokens);
        $googleUser = (new Oauth2($client))->userinfo->get();
        $integration = TenantGoogleIntegration::firstOrNew([
            'tenant_id' => $tenantId,
            'provider' => 'google',
        ]);

        $previous = $integration->credentials ?? [];
        $refreshToken = $tokens['refresh_token'] ?? ($previous['refresh_token'] ?? null);
        if (!$refreshToken) {
            throw new HttpException(422, 'Google did not provide offline access. Revoke the old Cloud Bistro grant and reconnect.');
        }

        $integration->fill([
            'status' => TenantGoogleIntegration::STATUS_CONNECTED,
            'google_account_email' => $googleUser->email,
            'granted_scopes' => preg_split('/\s+/', trim((string) ($tokens['scope'] ?? ''))) ?: [],
            'credentials' => [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $refreshToken,
                'token_type' => $tokens['token_type'] ?? 'Bearer',
            ],
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'connected_at' => now(),
            'last_verified_at' => now(),
            'revoked_at' => null,
        ]);
        $integration->save();

        DB::table('tenant_integration_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $actor->id,
            'action' => 'google.connected',
            'metadata' => json_encode(['google_account_email' => $googleUser->email]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return $this->resultRedirect('connected');
    }

    public function firebaseProjects(Request $request, GoogleFirebaseService $firebase)
    {
        $tenant = $request->attributes->get('tenant');
        $integration = TenantGoogleIntegration::where('tenant_id', $tenant->id)
            ->where('provider', 'google')->firstOrFail();

        abort_unless($integration->isConnected(), 409, 'Connect Google before listing Firebase projects.');

        return response()->json(['data' => $firebase->listProjects($integration)]);
    }

    public function selectFirebaseProject(Request $request, GoogleFirebaseService $firebase)
    {
        $data = $request->validate([
            'project_id' => ['required', 'string', 'max:190', 'regex:/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/'],
        ]);
        $tenant = $request->attributes->get('tenant');
        $integration = TenantGoogleIntegration::where('tenant_id', $tenant->id)
            ->where('provider', 'google')->firstOrFail();

        $project = $firebase->selectProject($integration, $data['project_id']);

        DB::table('tenant_integration_audit_logs')->insert([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'action' => 'firebase.project.selected',
            'metadata' => json_encode(['project_id' => $project['project_id']]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['data' => $project]);
    }

    public function registerFirebaseApp(Request $request, GoogleFirebaseService $firebase)
    {
        $data = $request->validate([
            'app_type' => ['required', 'in:customer,delivery,kiosk'],
            'platform' => ['required', 'in:android,ios'],
            'application_identifier' => [
                'required', 'string', 'max:190',
                'regex:/^[A-Za-z0-9-]+(\\.[A-Za-z0-9-]+)+$/',
            ],
        ]);
        $tenant = $request->attributes->get('tenant');
        $integration = TenantGoogleIntegration::where('tenant_id', $tenant->id)
            ->where('provider', 'google')->firstOrFail();
        $identity = TenantMobileAppIdentity::query()
            ->where('tenant_id', $tenant->id)
            ->where('app_type', $data['app_type'])
            ->where('platform', $data['platform'])
            ->first();
        abort_if($identity && $identity->application_identifier !== $data['application_identifier'], 422,
            'Firebase application identifier must match the configured mobile app identity.');
        $identifierInUse = TenantMobileAppIdentity::query()
            ->where('platform', $data['platform'])
            ->where('application_identifier', $data['application_identifier'])
            ->where('tenant_id', '!=', $tenant->id)
            ->exists();
        abort_if($identifierInUse, 422, 'This application identifier is already assigned to another restaurant.');

        $registration = $firebase->registerApp(
            $integration,
            $data['app_type'],
            $data['platform'],
            $data['application_identifier']
        );

        TenantMobileAppIdentity::updateOrCreate(
            ['tenant_id' => $tenant->id, 'app_type' => $registration->app_type, 'platform' => $registration->platform],
            [
                'application_identifier' => $registration->application_identifier,
                'display_name' => $identity?->display_name ?? ($tenant->name.' '.ucfirst($registration->app_type)),
                'firebase_enabled' => true,
                'firebase_registration_id' => $registration->id,
            ]
        );

        DB::table('tenant_integration_audit_logs')->insert([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'action' => 'firebase.app.registered',
            'metadata' => json_encode([
                'app_type' => $registration->app_type,
                'platform' => $registration->platform,
                'application_identifier' => $registration->application_identifier,
                'firebase_app_id' => $registration->firebase_app_id,
            ]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json([
            'data' => [
                'app_type' => $registration->app_type,
                'platform' => $registration->platform,
                'application_identifier' => $registration->application_identifier,
                'firebase_app_id' => $registration->firebase_app_id,
                'status' => $registration->status,
                'registered_at' => $registration->registered_at,
            ],
        ], $registration->wasRecentlyCreated ? 201 : 200);
    }

    public function firebaseAppConfiguration(Request $request, int $registrationId)
    {
        $tenant = $request->attributes->get('tenant');
        $registration = TenantAppRegistration::where('tenant_id', $tenant->id)
            ->whereKey($registrationId)
            ->where('status', TenantAppRegistration::STATUS_REGISTERED)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'app_type' => $registration->app_type,
                'platform' => $registration->platform,
                'application_identifier' => $registration->application_identifier,
                'firebase_app_id' => $registration->firebase_app_id,
                'configuration' => $registration->configuration,
            ],
        ]);
    }

    public function status(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        $integration = TenantGoogleIntegration::where('tenant_id', $tenant->id)
            ->where('provider', 'google')->first();

        return response()->json([
            'data' => [
                'connected' => $integration?->isConnected() ?? false,
                'status' => $integration?->status ?? TenantGoogleIntegration::STATUS_NOT_CONNECTED,
                'google_account_email' => $integration?->google_account_email,
                'google_project_id' => $integration?->google_project_id,
                'app_registrations' => $integration?->appRegistrations()->get(['app_type', 'platform', 'application_identifier', 'firebase_app_id', 'status', 'registered_at']),
                'connected_at' => $integration?->connected_at,
                'last_verified_at' => $integration?->last_verified_at,
            ],
        ]);
    }

    public function disconnect(Request $request)
    {
        $tenant = $request->attributes->get('tenant');
        $integration = TenantGoogleIntegration::where('tenant_id', $tenant->id)
            ->where('provider', 'google')->firstOrFail();

        $credentials = $integration->credentials ?? [];
        $remoteRevoked = false;
        $token = $credentials['refresh_token'] ?? ($credentials['access_token'] ?? null);
        if ($token) {
            try {
                $remoteRevoked = (bool) $this->client()->revokeToken($token);
            } catch (\Throwable $exception) {
                report(new \RuntimeException('Google grant revocation failed; local credentials were still removed.'));
            }
        }

        $integration->update([
            'status' => TenantGoogleIntegration::STATUS_REVOKED,
            'credentials' => null,
            'revoked_at' => now(),
        ]);

        DB::table('tenant_integration_audit_logs')->insert([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'action' => 'google.disconnected',
            'metadata' => json_encode(['remote_revocation_confirmed' => $remoteRevoked]),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['message' => 'Google connection removed.']);
    }

    private function client(): GoogleClient
    {
        $client = new GoogleClient();
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setRedirectUri((string) config('services.google.redirect'));
        abort_if(
            !config('services.google.client_id') || !config('services.google.client_secret') || !config('services.google.redirect'),
            503,
            'Google integration is not configured on this Cloud Bistro installation.'
        );

        return $client;
    }

    private function stateKey(string $state): string
    {
        return 'tenant-google-oauth:'.hash('sha256', $state);
    }

    private function resultRedirect(string $result): RedirectResponse
    {
        $url = (string) config('services.google.result_redirect', url('/admin/settings/integrations'));
        return redirect()->away($url.'?google_connection='.$result);
    }
}
