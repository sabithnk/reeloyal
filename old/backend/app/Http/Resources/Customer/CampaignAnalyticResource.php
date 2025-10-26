<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignAnalyticResource extends JsonResource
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
            'campaign_id' => $this->campaign_id,
            'influencer_id' => $this->influencer_id,
            'total_views' => $this->total_views,
            'total_engagement' => $this->total_engagement,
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
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
            'influencer' => new InfluencerResource($this->whenLoaded('influencer')),
        ];
    }
} 