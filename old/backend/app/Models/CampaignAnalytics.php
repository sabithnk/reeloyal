<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignAnalytics extends Model
{
    protected $fillable = [
        'campaign_id',
        'total_views',
        'total_likes',
        'total_comments',
        'total_shares',
        'total_reach',
        'total_impressions',
        'total_clicks',
        'total_conversions',
        'conversion_rate',
        'platform_metrics',
        'content_performance',
        'audience_demographics',
        'audience_interests',
        'audience_locations',
    ];

    protected $casts = [
        'platform_metrics' => 'array',
        'content_performance' => 'array',
        'audience_demographics' => 'array',
        'audience_interests' => 'array',
        'audience_locations' => 'array',
    ];

    /**
     * Get the campaign that owns the analytics.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InfluencerCampaign::class);
    }
} 