<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InfluencerCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'influencer_id',
        'business_id',
        'name',
        'description',
        'type',
        'status',
        'start_date',
        'end_date',
        'budget',
        'commission_rate',
        'requirements',
        'deliverables',
        'guidelines',
        'analytics',
        'earnings',
        'statistics',
        'timeline',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'requirements' => 'array',
        'deliverables' => 'array',
        'guidelines' => 'array',
        'analytics' => 'array',
        'earnings' => 'array',
        'statistics' => 'array',
        'timeline' => 'array',
    ];

    /**
     * Get the influencer that owns the campaign.
     */
    public function influencer(): BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }

    /**
     * Get the business that owns the campaign.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the products associated with the campaign.
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'campaign_products')
            ->withPivot('quantity', 'price')
            ->withTimestamps();
    }

    /**
     * Get the analytics for the campaign.
     */
    public function analytics(): HasOne
    {
        return $this->hasOne(CampaignAnalytic::class);
    }

    /**
     * Get the deliverables for the campaign.
     */
    public function deliverables(): HasMany
    {
        return $this->hasMany(CampaignDeliverable::class);
    }

    /**
     * Get the notifications for the campaign.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(CampaignNotification::class);
    }

    /**
     * Get the campaign's duration in days.
     */
    public function getDurationAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date);
    }

    /**
     * Get the campaign's status.
     */
    public function getStatusAttribute(): string
    {
        if ($this->attributes['status'] === 'active') {
            if (now()->isAfter($this->end_date)) {
                return 'completed';
            }
            if (now()->isBefore($this->start_date)) {
                return 'scheduled';
            }
        }
        return $this->attributes['status'];
    }

    /**
     * Get the campaign's progress.
     */
    public function getProgressAttribute(): array
    {
        $totalDeliverables = $this->deliverables()->count();
        $completedDeliverables = $this->deliverables()->where('status', 'completed')->count();

        return [
            'total_deliverables' => $totalDeliverables,
            'completed_deliverables' => $completedDeliverables,
            'percentage' => $totalDeliverables > 0 ? ($completedDeliverables / $totalDeliverables) * 100 : 0,
        ];
    }

    /**
     * Get the campaign's earnings.
     */
    public function getEarningsAttribute(): array
    {
        $totalEarnings = $this->earnings()->sum('amount');
        $pendingEarnings = $this->earnings()->where('status', 'pending')->sum('amount');
        $paidEarnings = $this->earnings()->where('status', 'paid')->sum('amount');

        return [
            'total' => $totalEarnings,
            'pending' => $pendingEarnings,
            'paid' => $paidEarnings,
        ];
    }

    /**
     * Get the campaign's analytics summary.
     */
    public function getAnalyticsSummaryAttribute(): array
    {
        if (!$this->analytics) {
            return [
                'total_reach' => 0,
                'total_engagement' => 0,
                'total_clicks' => 0,
                'total_conversions' => 0,
                'conversion_rate' => 0,
            ];
        }

        return [
            'total_reach' => $this->analytics->total_reach,
            'total_engagement' => $this->analytics->total_engagement,
            'total_clicks' => $this->analytics->total_clicks,
            'total_conversions' => $this->analytics->total_conversions,
            'conversion_rate' => $this->analytics->conversion_rate,
        ];
    }

    /**
     * Get the campaign's requirements summary.
     */
    public function getRequirementsSummaryAttribute(): array
    {
        return [
            'approval_required' => $this->approval_required,
            'revision_limit' => $this->revision_limit,
            'platforms' => $this->platforms,
            'hashtags' => $this->hashtags,
            'tracking_codes' => $this->tracking_codes,
        ];
    }

    /**
     * Get the campaign's payment summary.
     */
    public function getPaymentSummaryAttribute(): array
    {
        return [
            'budget' => $this->budget,
            'commission_rate' => $this->commission_rate,
            'payment_terms' => $this->payment_terms,
            'earnings' => $this->earnings,
        ];
    }
} 