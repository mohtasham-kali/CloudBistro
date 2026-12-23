<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;
use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemAttribute extends Model
{
    use BelongsToTenant;
    protected static function booted(): void
    {
        static::creating(function ($model): void {
            $tenant = app(TenantContext::class)->current();
            if ($tenant) {
                $model->tenant_id = $tenant->id;
            }
        });
    }

    use HasFactory, Translatable;

    protected $table = "item_attributes";
    protected $fillable = ['name', 'status'];
    protected $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'name'   => 'string',
        'status' => 'integer',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->getTranslation('name');
    }
}
