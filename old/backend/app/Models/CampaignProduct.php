<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignProduct extends Model
{
    protected $fillable = [
        'campaign_id',
        'product_id',
        'quantity',
        'price',
    ];

    /**
     * Get the campaign that owns the product.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(InfluencerCampaign::class, 'campaign_id');
    }

    /**
     * Get the product associated with the campaign.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
} 