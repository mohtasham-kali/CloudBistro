<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use App\Libraries\AppLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItemVariation extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $table = "item_variations";
    protected $appends = ['convert_price', 'currency_price', 'flat_price'];

    protected $fillable = [
        'item_id',
        'item_attribute_id',
        'name',
        'price',
        'caution',
        'status'
    ];
    protected $casts = [
        'id'                => 'integer',
        'item_id'           => 'integer',
        'item_attribute_id' => 'integer',
        'name'              => 'string',
        'price'             => 'decimal:6',
        'caution'           => 'string',
        'status'            => 'integer',
    ];

    public function item()
    {
        $relation = $this->belongsTo(Item::class);
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }

    public function itemAttribute()
    {
        $relation = $this->belongsTo(ItemAttribute::class);
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }

    public function getCurrencyPriceAttribute(): string
    {
        return AppLibrary::currencyAmountFormat($this->price);
    }

    public function getFlatPriceAttribute(): string
    {
        return AppLibrary::currencyAmountFormat($this->price);
    }

    public function getConvertPriceAttribute(): float
    {
        return AppLibrary::convertAmountFormat($this->price);
    }
}
