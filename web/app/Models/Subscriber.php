<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = "subscribers";
    protected $fillable = ['email'];
    protected $casts = [
        'id'    => 'integer',
        'email' => 'string',
    ];
}
