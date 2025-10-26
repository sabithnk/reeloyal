<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignTimelineResource extends JsonResource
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
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'milestones' => $this->timeline['milestones'] ?? [],
            'deliverables' => $this->timeline['deliverables'] ?? [],
            'events' => $this->timeline['events'] ?? [],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
        ];
    }
} 