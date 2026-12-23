<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Tenancy\TenantContext;

class OfferItem extends Model
{
    use BelongsToTenant;
    use HasFactory;
    protected $table = "offer_items";
    protected $fillable = ['offer_id', 'item_id'];
    protected $casts = [
        'id'       => 'integer',
        'offer_id' => 'integer',
        'item_id'  => 'integer',
    ];

    public function offer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        $relation = $this->belongsTo(Offer::class, 'offer_id', 'id');
        $tenant = app(TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
    public function item(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        $relation = $this->belongsTo(Item::class, 'item_id', 'id')->withTrashed();
        $tenant = app(TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
}