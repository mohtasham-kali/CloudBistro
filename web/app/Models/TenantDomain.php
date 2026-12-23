<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TenantDomain extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_DISABLED = 'disabled';
    public const STATUS_FAILED = 'failed';

    public const TYPE_CUSTOM = 'custom';
    public const TYPE_PLATFORM_SUBDOMAIN = 'platform_subdomain';

    protected $fillable = [
        'tenant_id',
        'domain',
        'domain_type',
        'is_primary',
        'status',
        'verification_token_hash',
        'verified_at',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function setDomainAttribute(string $value): void
    {
        $domain = Str::lower(rtrim(trim($value), '.'));
        $this->attributes['domain'] = $domain;
        $this->attributes['domain_hash'] = hash('sha256', $domain);
    }

    public function setVerificationTokenAttribute(?string $value): void
    {
        $this->attributes['verification_token_hash'] = $value === null ? null : hash('sha256', $value);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED && $this->verified_at !== null;
    }
}
