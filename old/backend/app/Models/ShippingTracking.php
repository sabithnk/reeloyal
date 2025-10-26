<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingTracking extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'shipping_tracking';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'tracking_number',
        'carrier',
        'status',
        'tracking_details',
        'estimated_delivery',
        'delivered_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tracking_details' => 'array',
        'estimated_delivery' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * Get the order that owns the tracking.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Scope a query to only include active tracking.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('delivered_at');
    }

    /**
     * Update tracking information from carrier API.
     */
    public function updateFromCarrier()
    {
        // This would be implemented based on the specific carrier's API
        // For example, using a service like ShipStation, Shippo, or direct carrier APIs
        return $this;
    }

    /**
     * Mark the package as delivered.
     */
    public function markAsDelivered()
    {
        $this->status = 'delivered';
        $this->delivered_at = now();
        $this->save();

        return $this;
    }
} 