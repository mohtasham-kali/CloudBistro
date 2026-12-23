<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TenantAppInstallation extends Model
{
    public const TYPE_CUSTOMER = 'customer';
    public const TYPE_DELIVERY = 'delivery';
    public const TYPE_KIOSK = 'kiosk';

    public const PLATFORM_ANDROID = 'android';
    public const PLATFORM_IOS = 'ios';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'tenant_id',
        'app_type',
        'platform',
        'bundle_identifier',
        'status',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (TenantAppInstallation $installation): void {
            $installation->public_id ??= (string) Str::uuid();
        });
    }

    /**
     * Store only a one-way hash of an installation credential.
     * Never mass-assign or return the raw credential from this model.
     */
    public function setInstallationKeyAttribute(?string $value): void
    {
        $this->attributes['installation_key_hash'] = $value === null
            ? null
            : hash('sha256', $value);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
