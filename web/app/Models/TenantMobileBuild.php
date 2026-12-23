<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TenantMobileBuild extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = [
        'public_id', 'tenant_id', 'requested_by_platform_admin_id', 'app_type', 'platform',
        'status', 'version', 'build_number', 'artifact_name', 'artifact_path', 'artifact_disk', 'artifact_size',
        'artifact_sha256', 'configuration_snapshot', 'build_log', 'failure_reason', 'runner_job_id',
        'started_at', 'completed_at', 'downloaded_at', 'published_at', 'publication_channel', 'publication_url',
    ];

    protected function casts(): array
    {
        return [
            'configuration_snapshot' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'downloaded_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TenantMobileBuild $build): void {
            $build->public_id ??= (string) Str::uuid();
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'requested_by_platform_admin_id');
    }

    public function hasVerifiedArtifact(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED
            && $this->artifact_path !== null
            && $this->artifact_sha256 !== null
            && $this->artifact_size > 0;
    }
}
