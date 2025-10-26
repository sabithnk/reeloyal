<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InfluencerCampaignResource extends JsonResource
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
            'business_id' => $this->business_id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'status' => $this->status,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'budget' => $this->budget,
            'commission_rate' => $this->commission_rate,
            'requirements' => $this->requirements,
            'deliverables' => $this->deliverables,
            'products' => ProductResource::collection($this->whenLoaded('products')),
            'analytics' => new InfluencerAnalyticResource($this->whenLoaded('analytics')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 