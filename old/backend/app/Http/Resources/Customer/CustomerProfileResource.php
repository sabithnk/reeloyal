<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerProfileResource extends JsonResource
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
            'user_id' => $this->user_id,
            'business_id' => $this->business_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postal_code' => $this->postal_code,
            'date_of_birth' => $this->date_of_birth,
            'gender' => $this->gender,
            'profile_picture' => $this->profile_picture,
            'is_influencer' => $this->is_influencer,
            'influencer_tier' => $this->influencer_tier,
            'social_media_handles' => $this->social_media_handles,
            'preferences' => $this->preferences,
            'status' => $this->status,
            'verification_status' => $this->verification_status,
            'influencer_status' => $this->influencer_status,
            'loyalty_wallet' => new LoyaltyWalletResource($this->whenLoaded('loyaltyWallet')),
            'segments' => CustomerSegmentResource::collection($this->whenLoaded('segments')),
            'tags' => CustomerTagResource::collection($this->whenLoaded('tags')),
            'statistics' => [
                'total_orders' => $this->total_orders,
                'total_spent' => $this->total_spent,
                'average_order_value' => $this->average_order_value,
                'last_order_date' => $this->last_order_date,
                'days_since_last_order' => $this->days_since_last_order,
                'loyalty_points' => $this->loyalty_points,
                'loyalty_tier' => $this->loyalty_tier,
                'total_reviews' => $this->reviews()->count(),
                'average_rating' => $this->reviews()->avg('rating'),
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 