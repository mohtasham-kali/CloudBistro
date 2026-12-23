<?php

namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = "messages";
    protected $fillable = ['tenant_id', 'branch_id', 'user_id'];
    protected $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
        'branch_id' => 'integer',
        'user_id'   => 'integer',
    ];


    public function messageHistory(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MessageHistory::class, 'message_id', 'id')->orderBy('id', 'desc');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
