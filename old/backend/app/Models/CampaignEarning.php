<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignEarning extends Model
{
    protected $fillable = [
        'campaign_id',
        'influencer_id',
        'amount',
        'type',
        'status',
        'payment_date',
        'payment_method',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'datetime',
    ];

    /**
     * Get the campaign that owns the earning.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InfluencerCampaign::class, 'campaign_id');
    }

    /**
     * Get the influencer that owns the earning.
     */
    public function influencer(): BelongsTo
    {
        return $this->belongsTo(Influencer::class, 'influencer_id');
    }
} 