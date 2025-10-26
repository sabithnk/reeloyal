<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InfluencerAnalyticResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'influencer_id' => $this->influencer_id,
            'total_followers' => $this->total_followers,
            'total_engagement' => $this->total_engagement,
            'average_engagement_rate' => $this->average_engagement_rate,
            'total_reach' => $this->total_reach,
            'total_impressions' => $this->total_impressions,
            'total_clicks' => $this->total_clicks,
            'total_conversions' => $this->total_conversions,
            'conversion_rate' => $this->conversion_rate,
            'platform_metrics' => $this->platform_metrics,
            'content_performance' => $this->content_performance,
            'audience_demographics' => $this->audience_demographics,
            'audience_interests' => $this->audience_interests,
            'audience_locations' => $this->audience_locations,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 