<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class RecurringContributionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'member' => new MemberResource($this->whenLoaded('member')),
            'contribution_type' => new ContributionTypeResource($this->whenLoaded('contributionType')),
            'amount' => $this->amount,
            'frequency' => $this->frequency,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'max_occurrences' => $this->max_occurrences,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'description' => $this->description,
            'is_tax_deductible' => $this->is_tax_deductible,
            'tax_deduction_amount' => $this->tax_deduction_amount,
            'is_anonymous' => $this->is_anonymous,
            'is_public' => $this->is_public,
            'payment_details' => $this->payment_details,
            'last_processed_at' => $this->last_processed_at,
            'next_processing_date' => $this->next_processing_date,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'formatted_amount' => $this->formatted_amount,
            'formatted_tax_deduction_amount' => $this->formatted_tax_deduction_amount,
            'formatted_start_date' => $this->formatted_start_date,
            'formatted_end_date' => $this->formatted_end_date,
            'formatted_last_processed_at' => $this->formatted_last_processed_at,
            'formatted_next_processing_date' => $this->formatted_next_processing_date,
            'frequency_label' => $this->frequency_label,
            'status_label' => $this->status_label,
            'status_color' => $this->status_color,
            'can_be_processed' => $this->canBeProcessed(),
            'is_active' => $this->isActive(),
            'is_paused' => $this->isPaused(),
            'is_cancelled' => $this->isCancelled(),
            'contributions' => ContributionResource::collection($this->whenLoaded('contributions')),
            'links' => [
                'self' => route('api.recurring-contributions.show', $this->id),
                'update' => route('api.recurring-contributions.update', $this->id),
                'delete' => route('api.recurring-contributions.destroy', $this->id),
                'pause' => route('api.recurring-contributions.pause', $this->id),
                'resume' => route('api.recurring-contributions.resume', $this->id),
            ],
        ];
    }
} 