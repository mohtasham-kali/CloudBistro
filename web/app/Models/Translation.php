<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'tenant_id',
        'translatable_type',
        'translatable_id',
        'locale',
        'key',
        'value',
    ];

    public function translatable()
    {
        return $this->morphTo();
    }
}
