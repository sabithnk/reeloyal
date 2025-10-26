<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InfluencerProfileResource extends JsonResource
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
            'customer_id' => $this->customer_id,
            'business_id' => $this->business_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'profile_picture' => $this->profile_picture,
            'tier' => $this->tier,
            'specialization' => $this->specialization,
            'bio' => $this->bio,
            'website' => $this->website,
            'social_media_handles' => $this->social_media_handles,
            'engagement_metrics' => $this->engagement_metrics,
            'content_categories' => $this->content_categories,
            'commission_rate' => $this->commission_rate,
            'status' => $this->status,
            'verification_status' => $this->verification_status,
            'campaign_statistics' => $this->campaign_statistics,
            'earnings_statistics' => $this->earnings_statistics,
            'social_media_statistics' => $this->social_media_statistics,
            'analytics' => new InfluencerAnalyticResource($this->whenLoaded('analytics')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 