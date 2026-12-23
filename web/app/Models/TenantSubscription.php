<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantSubscription extends Model
{
    protected $fillable = ['tenant_id', 'feature_package_id', 'feature_snapshot', 'package_name_snapshot', 'price_snapshot', 'currency_snapshot', 'is_custom_assignment', 'billing_period_snapshot', 'grace_period_days_snapshot', 'status', 'starts_at', 'ends_at', 'grace_ends_at', 'approved_by', 'previous_subscription_id'];
    protected $casts = ['feature_snapshot' => 'array', 'price_snapshot' => 'decimal:2', 'is_custom_assignment' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'grace_ends_at' => 'datetime'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function package() { return $this->belongsTo(FeaturePackage::class, 'feature_package_id'); }
    public function payments() { return $this->hasMany(SubscriptionPayment::class); }
    public function previousSubscription() { return $this->belongsTo(self::class, 'previous_subscription_id'); }
}