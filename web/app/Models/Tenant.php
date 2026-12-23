<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_PROVISIONING = 'provisioning';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'name',
        'slug',
        'status',
        'timezone',
        'locale',
        'assigned_plan_name',
        'subscription_status',
        'subscription_ends_at',
        'app_release_channel',
        'minimum_app_version',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            $tenant->public_id ??= (string) Str::uuid();
        });
    }

    public function domains()
    {
        return $this->hasMany(TenantDomain::class);
    }

    public function appInstallations()
    {
        return $this->hasMany(TenantAppInstallation::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->deleted_at === null;
    }
}
