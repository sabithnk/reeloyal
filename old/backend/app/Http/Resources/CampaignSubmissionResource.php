<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CampaignSubmissionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'campaign' => new CampaignResource($this->whenLoaded('campaign')),
            'influencer' => new InfluencerProfileResource($this->whenLoaded('influencer')),
            'content_type' => $this->content_type,
            'content_url' => $this->content_url,
            'platform' => $this->platform,
            'views' => $this->views,
            'engagement' => $this->engagement,
            'status' => $this->status,
            'feedback' => $this->feedback,
            'screenshots' => $this->screenshots->map(function ($screenshot) {
                return [
                    'id' => $screenshot->id,
                    'path' => asset('storage/' . $screenshot->path),
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 