<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'joining_fee',
        'yearly_fee',
        'status',
        'is_public',
        'commission_rate',
        'loyalty_config_flexibility_level',
        'features',
        'limits'
    ];

    protected $casts = [
        'joining_fee' => 'decimal:2',
        'yearly_fee' => 'decimal:2',
        'is_public' => 'boolean',
        'commission_rate' => 'decimal:2',
        'features' => 'array',
        'limits' => 'array'
    ];

    /**
     * Get businesses subscribed to this plan
     */
    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'active_subscription_plan_id');
    }

    /**
     * Get subscription history for this plan
     */
    public function subscriptionHistory(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class);
    }

    /**
     * Get upgrade/downgrade requests for this plan
     */
    public function upgradeRequests(): HasMany
    {
        return $this->hasMany(SubscriptionUpgradeRequest::class, 'new_plan_id');
    }

    /**
     * Get downgrade requests for this plan
     */
    public function downgradeRequests(): HasMany
    {
        return $this->hasMany(SubscriptionDowngradeRequest::class, 'new_plan_id');
    }

    /**
     * Check if a feature is enabled for this plan
     */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? []);
    }

    /**
     * Get a specific limit value
     */
    public function getLimit(string $limit): ?int
    {
        return $this->limits[$limit] ?? null;
    }

    /**
     * Check if plan is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if plan is public
     */
    public function isPublic(): bool
    {
        return $this->is_public;
    }
} 