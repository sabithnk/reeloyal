<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoyaltyRewardResource extends JsonResource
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
            'loyalty_program_id' => $this->loyalty_program_id,
            'name' => $this->name,
            'description' => $this->description,
            'points_required' => $this->points_required,
            'type' => $this->type,
            'value' => $this->value,
            'is_active' => $this->is_active,
            'expiry_date' => $this->expiry_date,
            'redemptions' => $this->whenLoaded('redemptions', function () {
                return $this->redemptions->map(function ($redemption) {
                    return [
                        'id' => $redemption->id,
                        'member' => [
                            'id' => $redemption->member->id,
                            'user' => [
                                'id' => $redemption->member->user->id,
                                'name' => $redemption->member->user->name
                            ]
                        ],
                        'points_used' => $redemption->points_used,
                        'status' => $redemption->status,
                        'redeemed_at' => $redemption->created_at
                    ];
                });
            }),
            'total_redemptions' => $this->redemptions()->count(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 