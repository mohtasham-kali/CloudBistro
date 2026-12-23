<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;
use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Coupon extends Model implements HasMedia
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

    use HasFactory, InteractsWithMedia, Translatable;

    protected $table = "coupons";

    protected $fillable = [
        'name',
        'description',
        'code',
        'start_date',
        'end_date',
        'discount',
        'discount_type',
        'minimum_order',
        'maximum_discount',
        'limit_per_user'
    ];
    protected $casts = [
        'id'               => 'integer',
        'tenant_id'        => 'integer',
        'name'             => 'string',
        'description'      => 'string',
        'code'             => 'string',
        'start_date'       => 'datetime',
        'end_date'         => 'datetime',
        'discount'         => 'decimal:6',
        'discount_type'    => 'integer',
        'minimum_order'    => 'decimal:6',
        'maximum_discount' => 'decimal:6',
        'limit_per_user'   => 'integer',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->getTranslation('name');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getTranslation('description');
    }

    public function getImageAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('coupon'))) {
            return asset($this->getFirstMediaUrl('coupon'));
        }
        return asset('images/default/offer.png');
    }
}
