<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantGoogleIntegration extends Model
{
    public const STATUS_NOT_CONNECTED = 'not_connected';
    public const STATUS_CONNECTED = 'connected';
    public const STATUS_NEEDS_REAUTH = 'needs_reauth';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'tenant_id', 'provider', 'status', 'google_account_email',
        'google_project_id', 'google_project_number', 'granted_scopes',
        'credentials', 'token_expires_at', 'connected_at',
        'last_verified_at', 'revoked_at',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'granted_scopes' => 'array',
            'credentials' => 'encrypted:array',
            'token_expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function appRegistrations(): HasMany
    {
        return $this->hasMany(TenantAppRegistration::class, 'google_integration_id');
    }

    public function isConnected(): bool
    {
        return $this->status === self::STATUS_CONNECTED
            && $this->revoked_at === null
            && is_array($this->credentials)
            && !empty($this->credentials['refresh_token']);
    }
}
