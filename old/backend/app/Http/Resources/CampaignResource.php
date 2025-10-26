<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CampaignResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'type' => $this->type,
            'status' => $this->status,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'budget' => $this->budget,
            'requirements' => $this->requirements,
            'deliverables' => $this->deliverables,
            'compensation' => $this->compensation,
            'submissions' => CampaignSubmissionResource::collection($this->whenLoaded('submissions')),
            'total_submissions' => $this->submissions->count(),
            'total_views' => $this->submissions->sum('views'),
            'total_engagement' => $this->submissions->sum('engagement'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 