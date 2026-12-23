<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DefaultAccess extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = "default_access";
    protected $fillable = ['tenant_id', 'name', 'user_id', 'default_id'];

    protected $casts = [
        'id'         => 'integer',
        'tenant_id'  => 'integer',
        'name'       => 'string',
        'user_id'    => 'integer',
        'default_id' => 'integer',
    ];
}
