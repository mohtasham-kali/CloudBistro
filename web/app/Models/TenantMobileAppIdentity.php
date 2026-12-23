<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantMobileAppIdentity extends Model
{
    protected $fillable = [
        'tenant_id', 'app_type', 'platform', 'application_identifier', 'display_name',
        'api_base_url', 'branding', 'firebase_enabled', 'firebase_registration_id', 'minimum_version', 'release_channel',
    ];

    protected function casts(): array
    {
        return [
            'branding' => 'array',
            'firebase_enabled' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function firebaseRegistration(): BelongsTo
    {
        return $this->belongsTo(TenantAppRegistration::class, 'firebase_registration_id');
    }
}
