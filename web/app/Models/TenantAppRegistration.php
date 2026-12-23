<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantAppRegistration extends Model
{
    public const APP_CUSTOMER = 'customer';
    public const APP_DELIVERY = 'delivery';
    public const APP_KIOSK = 'kiosk';
    public const PLATFORM_ANDROID = 'android';
    public const PLATFORM_IOS = 'ios';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_NEEDS_CONFIGURATION = 'needs_configuration';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'tenant_id', 'google_integration_id', 'app_type', 'platform',
        'application_identifier', 'firebase_app_id', 'oauth_client_id',
        'status', 'configuration', 'registered_at', 'last_verified_at',
    ];

    protected $hidden = ['configuration'];

    protected function casts(): array
    {
        return [
            'configuration' => 'encrypted:array',
            'registered_at' => 'datetime',
            'last_verified_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function googleIntegration(): BelongsTo
    {
        return $this->belongsTo(TenantGoogleIntegration::class, 'google_integration_id');
    }
}
