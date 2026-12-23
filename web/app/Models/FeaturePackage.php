<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeaturePackage extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price', 'currency', 'billing_period', 'grace_period_days', 'is_active', 'sort_order'];
    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function features()
    {
        return $this->hasMany(PackageFeature::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }
}