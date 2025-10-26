<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EarningResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'influencer' => new InfluencerProfileResource($this->whenLoaded('influencer')),
            'campaign' => new CampaignResource($this->whenLoaded('campaign')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'amount' => $this->amount,
            'type' => $this->type,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'payment_reference' => $this->payment_reference,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 