<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use BelongsToTenant;
    use HasFactory;
    protected static function booted(): void
    {
        static::creating(function ($model): void {
            $tenant = app(TenantContext::class)->current();
            if ($tenant) {
                $model->tenant_id = $tenant->id;
            }
        });
    }

    protected $table = "branches";
    protected $fillable = ['name', 'email', 'phone', 'latitude', 'longitude', 'city', 'state', 'zip_code', 'address', 'zone', 'status'];
    protected $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'name'      => 'string',
        'email'     => 'string',
        'phone'     => 'string',
        'latitude'  => 'string',
        'longitude' => 'string',
        'city'      => 'string',
        'state'     => 'string',
        'zip_code'  => 'string',
        'address'   => 'string',
        'zone'      => 'string',
        'status'    => 'integer',
    ];
}