<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'business_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'date_of_birth',
        'gender',
        'profile_picture',
        'is_influencer',
        'influencer_tier',
        'social_media_handles',
        'preferences',
        'status',
        'last_login_at',
        'email_verified_at',
        'phone_verified_at',
    ];

    protected $casts = [
        'is_influencer' => 'boolean',
        'social_media_handles' => 'array',
        'preferences' => 'array',
        'date_of_birth' => 'date',
        'last_login_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
    ];

    /**
     * Get the user that owns the customer.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the business that owns the customer.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the loyalty wallet for the customer.
     */
    public function loyaltyWallet(): HasOne
    {
        return $this->hasOne(LoyaltyWallet::class);
    }

    /**
     * Get the orders for the customer.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the reviews for the customer.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Get the customer segments for the customer.
     */
    public function segments(): HasMany
    {
        return $this->hasMany(CustomerSegment::class);
    }

    /**
     * Get the customer tags for the customer.
     */
    public function tags(): HasMany
    {
        return $this->hasMany(CustomerTag::class);
    }

    /**
     * Get the customer notes for the customer.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    /**
     * Get the customer's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the customer's loyalty tier.
     */
    public function getLoyaltyTierAttribute(): ?string
    {
        return $this->loyaltyWallet?->tier;
    }

    /**
     * Get the customer's loyalty points.
     */
    public function getLoyaltyPointsAttribute(): int
    {
        return $this->loyaltyWallet?->points ?? 0;
    }

    /**
     * Get the customer's total orders.
     */
    public function getTotalOrdersAttribute(): int
    {
        return $this->orders()->count();
    }

    /**
     * Get the customer's total spent.
     */
    public function getTotalSpentAttribute(): float
    {
        return $this->orders()->sum('total_amount');
    }

    /**
     * Get the customer's average order value.
     */
    public function getAverageOrderValueAttribute(): float
    {
        $totalOrders = $this->total_orders;
        if ($totalOrders === 0) {
            return 0;
        }
        return $this->total_spent / $totalOrders;
    }

    /**
     * Get the customer's last order.
     */
    public function getLastOrderAttribute(): ?Order
    {
        return $this->orders()->latest()->first();
    }

    /**
     * Get the customer's last order date.
     */
    public function getLastOrderDateAttribute(): ?string
    {
        return $this->last_order?->created_at?->format('Y-m-d');
    }

    /**
     * Get the customer's days since last order.
     */
    public function getDaysSinceLastOrderAttribute(): ?int
    {
        if (!$this->last_order_date) {
            return null;
        }
        return now()->diffInDays($this->last_order->created_at);
    }

    /**
     * Get the customer's social media handles.
     */
    public function getSocialMediaHandlesAttribute(): array
    {
        return $this->attributes['social_media_handles'] ?? [];
    }

    /**
     * Get the customer's preferences.
     */
    public function getPreferencesAttribute(): array
    {
        return $this->attributes['preferences'] ?? [];
    }

    /**
     * Get the customer's status.
     */
    public function getStatusAttribute(): string
    {
        return $this->attributes['status'] ?? 'active';
    }

    /**
     * Get the customer's verification status.
     */
    public function getVerificationStatusAttribute(): array
    {
        return [
            'email' => !is_null($this->email_verified_at),
            'phone' => !is_null($this->phone_verified_at),
        ];
    }

    /**
     * Get the customer's influencer status.
     */
    public function getInfluencerStatusAttribute(): array
    {
        if (!$this->is_influencer) {
            return [
                'is_influencer' => false,
                'tier' => null,
                'social_media_handles' => [],
            ];
        }

        return [
            'is_influencer' => true,
            'tier' => $this->influencer_tier,
            'social_media_handles' => $this->social_media_handles,
        ];
    }
} 