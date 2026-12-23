<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;
use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Offer extends Model implements HasMedia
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

    protected $table = "offers";
    protected $fillable = ['name', 'slug', 'amount', 'status', 'start_date', 'end_date'];
    protected $casts = [
        'id'         => 'integer',
        'tenant_id'  => 'integer',
        'name'       => 'string',
        'slug'       => 'string',
        'amount'     => 'decimal:6',
        'status'     => 'integer',
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->getTranslation('name');
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        $relation = $this->belongsToMany(Item::class, 'offer_items');
        $tenant = app(TenantContext::class)->current();

        return $tenant ? $relation->where('items.tenant_id', $tenant->id) : $relation;
    }

    public function offerItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $relation = $this->hasMany(OfferItem::class, 'offer_id', 'id');
        $tenant = app(TenantContext::class)->current();

        return $tenant ? $relation->whereHas('item', fn ($query) => $query->where('tenant_id', $tenant->id)) : $relation;
    }

    public function getCoverAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('offer'))) {
            $offer = $this->getMedia('offer')->last();
            return $offer->getUrl('cover');
        }
        return asset('images/default/offer.png');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('cover')->width(548)->height(140)->keepOriginalImageFormat()->sharpen(10);
    }
}
