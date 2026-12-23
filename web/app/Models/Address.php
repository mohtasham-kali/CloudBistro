<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = "addresses";
    protected $fillable    = ['tenant_id', 'label', 'address', 'user_id', 'apartment', 'latitude', 'longitude'];
    protected $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'label'     => 'string',
        'address'   => 'string',
        'user_id'   => 'integer',
        'apartment' => 'string',
        'latitude'  => 'string',
        'longitude' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
