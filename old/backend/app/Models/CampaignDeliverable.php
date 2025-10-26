<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignDeliverable extends Model
{
    protected $fillable = [
        'campaign_id',
        'type',
        'content',
        'file_path',
        'platform',
        'post_url',
        'engagement_metrics',
        'notes',
        'status',
        'feedback',
    ];

    protected $casts = [
        'engagement_metrics' => 'array',
    ];

    /**
     * Get the campaign that owns the deliverable.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InfluencerCampaign::class);
    }
} 