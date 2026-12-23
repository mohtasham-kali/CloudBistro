<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuTemplate extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = "menu_templates";
    protected $fillable = ['tenant_id', 'name'];
    protected $casts = [
        'id'   => 'integer',
        'tenant_id' => 'integer',
        'name' => 'string',
    ];
}
