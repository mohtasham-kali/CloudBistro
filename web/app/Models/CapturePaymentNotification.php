<?php

namespace App\Models;


use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CapturePaymentNotification extends Model
{
    use BelongsToTenant;
    public $timestamps = false;
    protected $table = "capture_payment_notifications";
    protected $primaryKey = "order_id";
    public $incrementing = false;
    protected $keyType = "int";
    protected $fillable = ['tenant_id', 'order_id', 'token', 'created_at'];
    protected $casts = [
        'tenant_id'  => 'integer',
        'order_id'   => 'integer',
        'token'      => 'string',
        'created_at' => 'datetime',
    ];
}
