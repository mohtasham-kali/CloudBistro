<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $hidden = ['proof_disk', 'proof_path'];

    protected $fillable = ['tenant_id', 'tenant_subscription_id', 'submitted_by', 'payment_channel', 'transaction_reference', 'amount', 'currency', 'paid_at', 'proof_disk', 'proof_path', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function subscription() { return $this->belongsTo(TenantSubscription::class, 'tenant_subscription_id'); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewer() { return $this->belongsTo(PlatformAdmin::class, 'reviewed_by'); }
}