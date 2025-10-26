<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InfluencerProfileResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'bio' => $this->bio,
            'niche' => $this->niche,
            'website' => $this->website,
            'total_followers' => $this->socialAccounts->sum('followers'),
            'average_engagement' => $this->socialAccounts->avg('engagement_rate'),
            'social_accounts' => SocialAccountResource::collection($this->whenLoaded('socialAccounts')),
            'badges' => BadgeResource::collection($this->whenLoaded('badges')),
            'campaigns' => CampaignResource::collection($this->whenLoaded('campaigns')),
            'earnings' => EarningResource::collection($this->whenLoaded('earnings')),
            'total_earnings' => $this->earnings->sum('amount'),
            'monthly_earnings' => $this->earnings()
                ->whereMonth('created_at', now()->month)
                ->sum('amount'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 