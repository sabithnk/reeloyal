<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionUpgradeRequest extends Model
{
    protected $fillable = [
        'business_id',
        'current_plan_id',
        'new_plan_id',
        'status',
        'pro_rated_amount',
        'payment_id',
        'effective_date',
        'notes',
        'metadata'
    ];

    protected $casts = [
        'pro_rated_amount' => 'decimal:2',
        'effective_date' => 'datetime',
        'metadata' => 'array'
    ];

    /**
     * Get the business that requested the upgrade
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the current subscription plan
     */
    public function currentPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'current_plan_id');
    }

    /**
     * Get the new subscription plan
     */
    public function newPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'new_plan_id');
    }

    /**
     * Get the payment record
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancialLedger::class, 'payment_id');
    }

    /**
     * Check if request is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if request is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if request is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
} 