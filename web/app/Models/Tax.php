<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;

use App\Enums\Status;
use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    use BelongsToTenant;
    use Translatable;

    protected static function booted(): void
    {
        static::creating(function ($model): void {
            $tenant = app(TenantContext::class)->current();
            if ($tenant) {
                $model->tenant_id = $tenant->id;
            }
        });
    }

    protected $table = "taxes";
    protected $fillable = ['name', 'code', 'tax_rate', 'type', 'status'];
    protected $casts = [
        'id'       => 'integer',
        'tenant_id' => 'integer',
        'name'     => 'string',
        'code'     => 'string',
        'tax_rate' => 'string',
        'type'     => 'integer',
        'status'   => 'integer',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->getTranslation('name');
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $relation = $this->hasMany(Item::class)->where(['status' => Status::ACTIVE]);
        $tenant = app(TenantContext::class)->current();

        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
}