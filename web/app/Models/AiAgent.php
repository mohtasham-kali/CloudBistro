<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiAgent extends Model
{
    use BelongsToTenant;
    protected $table = "ai_agents";
    protected $fillable = ['tenant_id', 'name', 'slug', 'misc', 'status'];
    protected $casts = [
        'id'     => 'integer',
        'tenant_id' => 'integer',
        'name'   => 'string',
        'slug'   => 'string',
        'misc'   => 'string',
        'status' => 'integer'
    ];

    public function gatewayOptions(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(GatewayOption::class, 'model');
    }
}
