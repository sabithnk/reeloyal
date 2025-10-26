<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingMethod extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the shipping rates for the method.
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    /**
     * Scope a query to only include active methods.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Calculate shipping cost for an order.
     */
    public function calculateCost($order)
    {
        $rate = $this->rates()
            ->where('shipping_zone_id', $order->shipping_zone_id)
            ->where('is_active', true)
            ->first();

        if (!$rate) {
            return null;
        }

        $cost = $rate->base_rate;
        $cost += $rate->per_item_rate * $order->items->count();
        $cost += $rate->per_weight_rate * $order->items->sum('weight');

        return $cost;
    }
} 