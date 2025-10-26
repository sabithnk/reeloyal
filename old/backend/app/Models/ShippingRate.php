<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingRate extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipping_method_id',
        'shipping_zone_id',
        'base_rate',
        'per_item_rate',
        'per_weight_rate',
        'min_order_amount',
        'max_order_amount',
        'min_weight',
        'max_weight',
        'estimated_days',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'base_rate' => 'decimal:2',
        'per_item_rate' => 'decimal:2',
        'per_weight_rate' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_order_amount' => 'decimal:2',
        'min_weight' => 'integer',
        'max_weight' => 'integer',
        'estimated_days' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the shipping method that owns the rate.
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'shipping_method_id');
    }

    /**
     * Get the shipping zone that owns the rate.
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    /**
     * Scope a query to only include active rates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Calculate shipping cost for an order.
     */
    public function calculateCost($order)
    {
        // Check order amount limits
        if ($this->min_order_amount && $order->total < $this->min_order_amount) {
            return null;
        }
        if ($this->max_order_amount && $order->total > $this->max_order_amount) {
            return null;
        }

        // Check weight limits
        $weight = $order->items->sum('weight');
        if ($this->min_weight && $weight < $this->min_weight) {
            return null;
        }
        if ($this->max_weight && $weight > $this->max_weight) {
            return null;
        }

        // Calculate cost
        $cost = $this->base_rate;
        $cost += $this->per_item_rate * $order->items->count();
        $cost += $this->per_weight_rate * $weight;

        return $cost;
    }
} 