<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignDeliverableResource extends JsonResource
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
            'type' => $this->type,
            'content' => $this->content,
            'file_path' => $this->file_path,
            'platform' => $this->platform,
            'post_url' => $this->post_url,
            'engagement_metrics' => $this->engagement_metrics,
            'notes' => $this->notes,
            'status' => $this->status,
            'feedback' => $this->feedback,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
        ];
    }
} 