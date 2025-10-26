<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InfluencerEarningResource extends JsonResource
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
            'campaign_id' => $this->campaign_id,
            'amount' => $this->amount,
            'type' => $this->type,
            'status' => $this->status,
            'payment_date' => $this->payment_date,
            'payment_method' => $this->payment_method,
            'transaction_id' => $this->transaction_id,
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 