<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionHistory extends Model
{
    protected $fillable = [
        'business_id',
        'subscription_plan_id',
        'action',
        'previous_plan_id',
        'effective_date',
        'expiry_date',
        'amount_paid',
        'payment_id',
        'notes',
        'metadata'
    ];

    protected $casts = [
        'effective_date' => 'datetime',
        'expiry_date' => 'datetime',
        'amount_paid' => 'decimal:2',
        'metadata' => 'array'
    ];

    /**
     * Get the business that owns this subscription history
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the subscription plan
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /**
     * Get the previous subscription plan
     */
    public function previousPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'previous_plan_id');
    }

    /**
     * Get the payment record
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancialLedger::class, 'payment_id');
    }
} 