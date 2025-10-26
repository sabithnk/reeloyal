<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LoyaltyRuleResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'conditions' => $this->conditions,
            'rewards' => $this->rewards,
            'points_multiplier' => $this->points_multiplier,
            'minimum_purchase' => $this->minimum_purchase,
            'minimum_points' => $this->minimum_points,
            'maximum_points' => $this->maximum_points,
            'applicable_categories' => $this->applicable_categories,
            'excluded_categories' => $this->excluded_categories,
            'applicable_products' => $this->applicable_products,
            'excluded_products' => $this->excluded_products,
            'is_active' => $this->is_active,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'is_active_now' => $this->is_active_now,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 