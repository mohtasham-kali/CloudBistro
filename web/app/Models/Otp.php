<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    use BelongsToTenant;
    protected $table = "otps";
    protected $fillable = ['tenant_id', 'phone', 'code', 'token', 'created_at'];
    protected $casts = [
        'tenant_id'  => 'integer',
        'phone'      => 'string',
        'code'       => 'string',
        'token'      => 'string',
        'created_at' => 'datetime',
    ];
    public $timestamps = false;
}
