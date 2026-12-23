<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use BelongsToTenant;
    use HasFactory;
    protected $table = "notifications";
    protected $fillable    = ['tenant_id', 'model_type', 'model_id', 'data', 'read_at'];
    protected $casts = [
        'id'         => 'integer',
        'tenant_id'  => 'integer',
        'model_type' => 'string',
        'model_id'   => 'integer',
        'data'       => 'string',
        'read_at'    => 'datetime',
    ];
}
