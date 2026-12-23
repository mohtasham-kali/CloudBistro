<?php

namespace App\Services\Platform;

use App\Models\TenantAppRegistration;
use App\Models\TenantGoogleIntegration;
use Google\Client as GoogleClient;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GoogleFirebaseService
{
    public function listProjects(TenantGoogleIntegration $integration): array
    {
        $token = $this->accessToken($integration);
        $http = new HttpClient(['base_uri' => 'https://firebase.googleapis.com/v1beta1/', 'timeout' => 20]);
        $projects = [];
        $pageToken = null;

        do {
            $query = ['pageSize' => 100];
            if ($pageToken) {
                $query['pageToken'] = $pageToken;
            }

            $data = $this->request($http, 'GET', 'projects', $token, ['query' => $query]);
            $projects = array_merge($projects, $data['results'] ?? []);
            $pageToken = $data['nextPageToken'] ?? null;
        } while ($pageToken && count($projects) < 1000);

        return array_map(static fn (array $project): array => [
            'project_id' => $project['projectId'] ?? null,
            'project_number' => $project['projectNumber'] ?? null,
            'display_name' => $project['displayName'] ?? ($project['projectId'] ?? 'Unnamed project'),
        ], array_values(array_filter($projects, static fn (array $project): bool => !empty($project['projectId']))));
    }

    public function selectProject(TenantGoogleIntegration $integration, string $projectId): array
    {
        $project = collect($this->listProjects($integration))
            ->firstWhere('project_id', $projectId);

        if (!$project) {
            throw new HttpException(422, 'That Firebase project is not accessible through the connected Google account.');
        }

        $integration->update([
            'google_project_id' => $project['project_id'],
            'google_project_number' => $project['project_number'],
            'last_verified_at' => now(),
        ]);

        return $project;
    }

    public function registerApp(
        TenantGoogleIntegration $integration,
        string $appType,
        string $platform,
        string $applicationIdentifier
    ): TenantAppRegistration {
        if (!$integration->isConnected() || !$integration->google_project_id) {
            throw new HttpException(409, 'Connect Google and select a Firebase project before registering apps.');
        }

        $existing = TenantAppRegistration::where('tenant_id', $integration->tenant_id)
            ->where('app_type', $appType)
            ->where('platform', $platform)
            ->first();

        if ($existing && $existing->application_identifier !== $applicationIdentifier) {
            throw new HttpException(409, 'This tenant app slot already uses a different application identifier.');
        }

        if ($existing && $existing->status === TenantAppRegistration::STATUS_REGISTERED) {
            return $existing;
        }

        $token = $this->accessToken($integration);
        $projectId = rawurlencode($integration->google_project_id);
        $resource = $platform === TenantAppRegistration::PLATFORM_ANDROID ? 'androidApps' : 'iosApps';
        $identifierField = $platform === TenantAppRegistration::PLATFORM_ANDROID ? 'packageName' : 'bundleId';
        $displayName = 'Cloud Bistro '.ucfirst($appType);

        $http = new HttpClient(['base_uri' => 'https://firebase.googleapis.com/v1beta1/', 'timeout' => 30]);
        $list = $this->request($http, 'GET', "projects/{$projectId}/{$resource}", $token);
        $apps = $list['apps'] ?? [];
        $remote = collect($apps)->firstWhere($identifierField, $applicationIdentifier);

        if (!$remote) {
            $remote = $this->request($http, 'POST', "projects/{$projectId}/{$resource}", $token, [
                'json' => [
                    'displayName' => $displayName,
                    $identifierField => $applicationIdentifier,
                ],
            ]);
        }

        $appId = $remote['appId'] ?? null;
        if (!$appId) {
            throw new HttpException(502, 'Firebase did not return an app registration identifier.');
        }

        $appIdPath = rawurlencode($appId);
        $configuration = $this->request(
            $http,
            'GET',
            "projects/{$projectId}/{$resource}/{$appIdPath}/config",
            $token
        );

        $registration = $existing ?? new TenantAppRegistration();
        $registration->fill([
            'tenant_id' => $integration->tenant_id,
            'google_integration_id' => $integration->id,
            'app_type' => $appType,
            'platform' => $platform,
            'application_identifier' => $applicationIdentifier,
            'firebase_app_id' => $appId,
            'status' => TenantAppRegistration::STATUS_REGISTERED,
            'configuration' => $configuration,
            'registered_at' => now(),
            'last_verified_at' => now(),
        ]);
        $registration->save();

        return $registration;
    }

    private function accessToken(TenantGoogleIntegration $integration): string
    {
        if (!$integration->isConnected()) {
            throw new HttpException(409, 'Connect a Google account before accessing Firebase.');
        }

        $credentials = $integration->credentials;
        if (!empty($credentials['access_token'])
            && $integration->token_expires_at
            && $integration->token_expires_at->gt(now()->addMinute())) {
            return $credentials['access_token'];
        }

        $client = new GoogleClient();
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $tokens = $client->fetchAccessTokenWithRefreshToken($credentials['refresh_token']);

        if (isset($tokens['error']) || empty($tokens['access_token'])) {
            $integration->update(['status' => TenantGoogleIntegration::STATUS_NEEDS_REAUTH]);
            throw new HttpException(401, 'Google authorization expired. Reconnect the restaurant Google account.');
        }

        $integration->update([
            'credentials' => array_merge($credentials, [
                'access_token' => $tokens['access_token'],
                'token_type' => $tokens['token_type'] ?? 'Bearer',
            ]),
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'status' => TenantGoogleIntegration::STATUS_CONNECTED,
            'last_verified_at' => now(),
        ]);

        return $tokens['access_token'];
    }

    private function request(
        HttpClient $http,
        string $method,
        string $uri,
        string $token,
        array $options = []
    ): array {
        try {
            $response = $http->request($method, $uri, array_merge($options, [
                'headers' => array_merge($options['headers'] ?? [], [
                    'Authorization' => 'Bearer '.$token,
                    'Accept' => 'application/json',
                ]),
            ]));
            $data = json_decode((string) $response->getBody(), true);

            return is_array($data) ? $data : [];
        } catch (GuzzleException $exception) {
            report(new \RuntimeException('Firebase Management API request failed with HTTP client error.'));
            throw new HttpException(502, 'Google Firebase could not complete the requested operation.');
        }
    }
}
