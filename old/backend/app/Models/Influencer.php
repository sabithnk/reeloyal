<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Influencer extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'business_id',
        'tier',
        'specialization',
        'bio',
        'website',
        'social_media_handles',
        'engagement_metrics',
        'content_categories',
        'commission_rate',
        'status',
        'verified_at',
        'last_campaign_at',
        'total_campaigns',
        'total_earnings',
        'average_engagement_rate',
    ];

    protected $casts = [
        'social_media_handles' => 'array',
        'engagement_metrics' => 'array',
        'content_categories' => 'array',
        'verified_at' => 'datetime',
        'last_campaign_at' => 'datetime',
        'commission_rate' => 'decimal:2',
        'total_earnings' => 'decimal:2',
        'average_engagement_rate' => 'decimal:2',
    ];

    /**
     * Get the customer that owns the influencer.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the business that owns the influencer.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the campaigns for the influencer.
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(InfluencerCampaign::class);
    }

    /**
     * Get the earnings for the influencer.
     */
    public function earnings(): HasMany
    {
        return $this->hasMany(InfluencerEarning::class);
    }

    /**
     * Get the analytics for the influencer.
     */
    public function analytics(): HasOne
    {
        return $this->hasOne(InfluencerAnalytic::class);
    }

    /**
     * Get the influencer's full name.
     */
    public function getFullNameAttribute(): string
    {
        return $this->customer->full_name;
    }

    /**
     * Get the influencer's profile picture.
     */
    public function getProfilePictureAttribute(): ?string
    {
        return $this->customer->profile_picture;
    }

    /**
     * Get the influencer's email.
     */
    public function getEmailAttribute(): string
    {
        return $this->customer->email;
    }

    /**
     * Get the influencer's phone.
     */
    public function getPhoneAttribute(): ?string
    {
        return $this->customer->phone;
    }

    /**
     * Get the influencer's verification status.
     */
    public function getVerificationStatusAttribute(): array
    {
        return [
            'verified' => !is_null($this->verified_at),
            'verified_at' => $this->verified_at,
            'tier' => $this->tier,
        ];
    }

    /**
     * Get the influencer's campaign statistics.
     */
    public function getCampaignStatisticsAttribute(): array
    {
        return [
            'total_campaigns' => $this->total_campaigns,
            'active_campaigns' => $this->campaigns()->where('status', 'active')->count(),
            'completed_campaigns' => $this->campaigns()->where('status', 'completed')->count(),
            'last_campaign_at' => $this->last_campaign_at,
            'average_engagement_rate' => $this->average_engagement_rate,
        ];
    }

    /**
     * Get the influencer's earnings statistics.
     */
    public function getEarningsStatisticsAttribute(): array
    {
        return [
            'total_earnings' => $this->total_earnings,
            'commission_rate' => $this->commission_rate,
            'monthly_earnings' => $this->earnings()
                ->whereMonth('created_at', now()->month)
                ->sum('amount'),
            'yearly_earnings' => $this->earnings()
                ->whereYear('created_at', now()->year)
                ->sum('amount'),
        ];
    }

    /**
     * Get the influencer's social media statistics.
     */
    public function getSocialMediaStatisticsAttribute(): array
    {
        return [
            'total_followers' => collect($this->engagement_metrics)->sum('followers'),
            'total_engagement' => collect($this->engagement_metrics)->sum('engagement'),
            'average_engagement_rate' => $this->average_engagement_rate,
            'platforms' => collect($this->social_media_handles)->map(function ($handle, $platform) {
                return [
                    'platform' => $platform,
                    'handle' => $handle,
                    'followers' => $this->engagement_metrics[$platform]['followers'] ?? 0,
                    'engagement' => $this->engagement_metrics[$platform]['engagement'] ?? 0,
                ];
            })->values(),
        ];
    }
} 