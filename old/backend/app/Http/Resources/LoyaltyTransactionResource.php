<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoyaltyTransactionResource extends JsonResource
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
            'loyalty_member_id' => $this->loyalty_member_id,
            'type' => $this->type,
            'points' => $this->points,
            'description' => $this->description,
            'reference_id' => $this->reference_id,
            'reference_type' => $this->reference_type,
            'member' => [
                'id' => $this->member->id,
                'user' => [
                    'id' => $this->member->user->id,
                    'name' => $this->member->user->name
                ],
                'points' => $this->member->points,
                'tier' => $this->member->tier
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 