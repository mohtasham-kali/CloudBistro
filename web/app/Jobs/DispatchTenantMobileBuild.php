<?php

namespace App\Jobs;

use App\Models\TenantMobileBuild;
use App\Models\TenantMobileSigningCredential;
use App\Support\Platform\MobileBuildStorage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DispatchTenantMobileBuild implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 45;

    public function __construct(public int $buildId) {}

    public function handle(): void
    {
        $build = TenantMobileBuild::findOrFail($this->buildId);
        if ($build->status !== TenantMobileBuild::STATUS_QUEUED) {
            return;
        }

        $token = (string) config('services.github_actions.token');
        $repository = (string) config('services.github_actions.repository');
        $workflow = (string) config('services.github_actions.workflow', 'mobile-release-build.yml');
        $ref = (string) config('services.github_actions.ref', 'main');

        if ($token === '' || !preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repository)) {
            $build->update([
                'status' => TenantMobileBuild::STATUS_BLOCKED,
                'failure_reason' => 'GitHub Actions is not configured. Set GITHUB_ACTIONS_TOKEN and GITHUB_ACTIONS_REPOSITORY.',
                'completed_at' => now(),
            ]);
            return;
        }

        $artifactDriver = (string) data_get($build->configuration_snapshot, 'artifact.disk', MobileBuildStorage::driver());
        if (!config('services.github_actions_build.secret')) {
            $build->update([
                'status' => TenantMobileBuild::STATUS_BLOCKED,
                'failure_reason' => 'The GitHub Actions HMAC secret (GITHUB_ACTIONS_BUILD_SECRET) must be configured before release builds.',
                'completed_at' => now(),
            ]);
            return;
        }

        if ($artifactDriver === 's3' && !MobileBuildStorage::isConfiguredFor('s3')) {
            $build->update([
                'status' => TenantMobileBuild::STATUS_BLOCKED,
                'failure_reason' => 'Private S3 storage is selected for this build, but S3 credentials are incomplete in Platform Settings.',
                'completed_at' => now(),
            ]);
            return;
        }

        $required = $build->platform === 'android'
            ? ['android_keystore']
            : ['ios_certificate', 'ios_profile'];
        $credentials = TenantMobileSigningCredential::query()
            ->where('tenant_id', $build->tenant_id)
            ->where('app_type', $build->app_type)
            ->where('platform', $build->platform)
            ->where('status', 'active')
            ->get()
            ->filter(fn (TenantMobileSigningCredential $credential): bool => $credential->isUsable())
            ->keyBy('credential_type');
        foreach ($required as $type) {
            if (!$credentials->has($type) || !is_array($credentials[$type]->encrypted_payload)) {
                $build->update([
                    'status' => TenantMobileBuild::STATUS_BLOCKED,
                    'failure_reason' => 'Required '.$type.' signing material is missing, revoked or expired.',
                    'completed_at' => now(),
                ]);
                return;
            }
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout(25)
                ->post('https://api.github.com/repos/'.$repository.'/actions/workflows/'.$workflow.'/dispatches', [
                    'ref' => $ref,
                    'inputs' => [
                        'build_id' => $build->public_id,
                        'app_type' => $build->app_type,
                        'platform' => $build->platform,
                    ],
                ]);

            if ($response->status() !== 204) {
                throw new \RuntimeException('GitHub Actions workflow dispatch returned HTTP '.$response->status().'.');
            }

            $build->refresh();
            if ($build->status === TenantMobileBuild::STATUS_QUEUED) {
                $build->update([
                    'status' => TenantMobileBuild::STATUS_RUNNING,
                    'started_at' => now(),
                    'runner_job_id' => 'github-actions:'.$build->public_id,
                    'build_log' => trim(($build->build_log ?? '')."\nDispatched to GitHub Actions workflow ".$workflow.'.'),
                ]);
            }
        } catch (\Throwable $exception) {
            Log::warning('GitHub Actions mobile build dispatch failed.', [
                'build_id' => $build->public_id,
                'exception_class' => $exception::class,
            ]);
            $build->refresh();
            if (in_array($build->status, [TenantMobileBuild::STATUS_QUEUED, TenantMobileBuild::STATUS_RUNNING], true)) {
                $build->update([
                    'status' => TenantMobileBuild::STATUS_FAILED,
                    'failure_reason' => 'GitHub Actions could not accept the mobile build workflow. Check repository access and workflow configuration.',
                    'completed_at' => now(),
                ]);
            }
            throw $exception;
        }
    }
}
