<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRate extends Model
{
    protected $fillable = [
        'country_id',
        'business_subcategory_id',
        'subscription_plan_id',
        'rate',
        'is_override',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'rate' => 'decimal:4',
        'is_override' => 'boolean',
    ];

    /**
     * Get the country associated with the commission rate
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the business subcategory associated with the commission rate
     */
    public function businessSubcategory(): BelongsTo
    {
        return $this->belongsTo(BusinessSubcategory::class);
    }

    /**
     * Get the subscription plan associated with the commission rate
     */
    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    /**
     * Get the user who created the commission rate
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the commission rate
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include global rates (no country override)
     */
    public function scopeGlobal($query)
    {
        return $query->whereNull('country_id');
    }

    /**
     * Scope a query to only include country-specific overrides
     */
    public function scopeCountryOverrides($query)
    {
        return $query->whereNotNull('country_id');
    }

    /**
     * Scope a query to only include rates for a specific country
     */
    public function scopeForCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    /**
     * Scope a query to only include rates for a specific business subcategory
     */
    public function scopeForSubcategory($query, $subcategoryId)
    {
        return $query->where('business_subcategory_id', $subcategoryId);
    }

    /**
     * Scope a query to only include rates for a specific subscription plan
     */
    public function scopeForPlan($query, $planId)
    {
        return $query->where('subscription_plan_id', $planId);
    }
} 