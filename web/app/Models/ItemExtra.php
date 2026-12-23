<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ItemExtra extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $table = "item_extras";
    protected $fillable = ['item_id', 'name', 'status', 'price'];
    protected $casts = [
        'id'      => 'integer',
        'item_id' => 'integer',
        'name'    => 'string',
        'status'  => 'integer',
        'price'   => 'decimal:6',
    ];

    public function item()
    {
        $relation = $this->belongsTo(Item::class, 'item_id', 'id');
        $tenant = app(\App\Support\Tenancy\TenantContext::class)->current();
        return $tenant ? $relation->where('tenant_id', $tenant->id) : $relation;
    }
}
