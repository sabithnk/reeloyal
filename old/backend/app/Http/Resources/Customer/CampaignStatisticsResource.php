<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignStatisticsResource extends JsonResource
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
            'deliverables' => [
                'total' => $this->statistics['total_deliverables'] ?? 0,
                'completed' => $this->statistics['completed_deliverables'] ?? 0,
                'pending' => $this->statistics['pending_deliverables'] ?? 0,
            ],
            'engagement' => [
                'average_engagement_rate' => $this->statistics['avg_engagement_rate'] ?? 0,
                'total_reach' => $this->statistics['total_reach'] ?? 0,
            ],
            'performance' => [
                'roi' => $this->statistics['roi'] ?? 0,
                'conversion_rate' => $this->statistics['conversion_rate'] ?? 0,
            ],
            'earnings' => [
                'total_earnings' => $this->earnings['total'] ?? 0,
                'commission_earned' => $this->earnings['commission'] ?? 0,
                'bonus_earned' => $this->earnings['bonus'] ?? 0,
                'pending_earnings' => $this->earnings['pending'] ?? 0,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'campaign' => new InfluencerCampaignResource($this->whenLoaded('campaign')),
        ];
    }
} 