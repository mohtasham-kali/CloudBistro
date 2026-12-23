<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantMobileSigningCredential extends Model
{
    protected $fillable = [
        'tenant_id', 'app_type', 'platform', 'credential_type', 'encrypted_payload',
        'fingerprint', 'status', 'expires_at', 'uploaded_by_platform_admin_id', 'rotated_at',
    ];

    protected $hidden = ['encrypted_payload'];

    protected function casts(): array
    {
        return [
            'encrypted_payload' => 'encrypted:array',
            'expires_at' => 'datetime',
            'rotated_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
