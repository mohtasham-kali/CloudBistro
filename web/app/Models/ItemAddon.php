<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItemAddon extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $table = "item_addons";
    protected $fillable = ['item_id', 'addon_item_id', 'addon_item_variation'];
    protected $casts = [
        'id'                   => 'integer',
        'item_id'              => 'integer',
        'addon_item_id'        => 'integer',
        'addon_item_variation' => 'string',
    ];

    public function item()
    {
        $relation = $this->belongsTo(Item::class, 'item_id', 'id');
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
    public function addonItem()
    {
        $relation = $this->belongsTo(Item::class, 'addon_item_id', 'id');
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
}
