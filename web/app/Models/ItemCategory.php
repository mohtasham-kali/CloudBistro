<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Support\Tenancy\TenantContext;
use App\Enums\Status;
use App\Traits\Translatable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ItemCategory extends Model implements HasMedia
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

    use InteractsWithMedia, Translatable;

    protected $table = "item_categories";
    protected $fillable = ['name', 'slug', 'description', 'status', 'sort'];
    protected $casts = [
        'id'          => 'integer',
        'tenant_id'   => 'integer',
        'name'        => 'string',
        'slug'        => 'string',
        'description' => 'string',
        'status'      => 'integer',
        'sort'        => 'integer'
    ];

    public function getNameAttribute(): ?string
    {
        return $this->getTranslation('name');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getTranslation('description');
    }

    public function getThumbAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('item-category'))) {
            $category = $this->getMedia('item-category')->last();
            return $category->getUrl('thumb');
        }
        return asset('images/category/thumb.png');
    }

    public function getCoverAttribute(): string
    {
        if (!empty($this->getFirstMediaUrl('item-category'))) {
            $category = $this->getMedia('item-category')->last();
            return $category->getUrl('cover');
        }
        return asset('images/category/cover.png');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(112)->height(72)->keepOriginalImageFormat()->sharpen(10);
        $this->addMediaConversion('cover')->width(400)->height(100)->keepOriginalImageFormat()->sharpen(10);
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        $relation = $this->hasMany(Item::class)->where(['status' => Status::ACTIVE]);
        $tenant = app(TenantContext::class)->current();

        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
}