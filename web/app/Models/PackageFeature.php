<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageFeature extends Model
{
    protected $fillable = ['feature_package_id', 'feature_key', 'label', 'is_enabled', 'limits'];
    protected $casts = ['is_enabled' => 'boolean', 'limits' => 'array'];

    public function package()
    {
        return $this->belongsTo(FeaturePackage::class, 'feature_package_id');
    }
}