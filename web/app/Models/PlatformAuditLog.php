<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformAuditLog extends Model
{
    protected $fillable = [
        'platform_admin_id',
        'tenant_id',
        'action',
        'subject_type',
        'subject_id',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected $casts = ['metadata' => 'array'];

    public function administrator()
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }
}
