<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignAnalyticsResource extends JsonResource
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
            'engagement' => [
                'total_views' => $this->total_views,
                'total_likes' => $this->total_likes,
                'total_comments' => $this->total_comments,
                'total_shares' => $this->total_shares,
            ],
            'reach' => [
                'total_reach' => $this->total_reach,
                'total_impressions' => $this->total_impressions,
            ],
            'conversion' => [
                'total_clicks' => $this->total_clicks,
                'total_conversions' => $this->total_conversions,
                'conversion_rate' => $this->conversion_rate,
            ],
            'platform_metrics' => $this->platform_metrics,
            'content_performance' => $this->content_performance,
            'audience' => [
                'demographics' => $this->audience_demographics,
                'interests' => $this->audience_interests,
                'locations' => $this->audience_locations,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
        ];
    }
} 