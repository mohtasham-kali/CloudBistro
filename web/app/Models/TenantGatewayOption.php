<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantGatewayOption extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_gateway_options';

    protected $fillable = [
        'tenant_id',
        'gateway_type',
        'gateway_id',
        'option',
        'value',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'gateway_id' => 'integer',
        'value' => 'encrypted',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
