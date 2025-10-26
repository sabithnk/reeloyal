<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'logo' => $this->logo,
            'cover_image' => $this->cover_image,
            'type' => $this->type,
            'status' => $this->status,
            'owner' => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
                'phone' => $this->owner->phone
            ],
            'contact' => [
                'email' => $this->contact_email,
                'phone' => $this->contact_phone,
                'website' => $this->website
            ],
            'address' => [
                'street' => $this->street,
                'city' => $this->city,
                'state' => $this->state,
                'country' => $this->country,
                'postal_code' => $this->postal_code,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude
            ],
            'social_media' => [
                'facebook' => $this->facebook,
                'twitter' => $this->twitter,
                'instagram' => $this->instagram,
                'linkedin' => $this->linkedin
            ],
            'operating_hours' => $this->operatingHours->map(function ($hours) {
                return [
                    'day' => $hours->day,
                    'open_time' => $hours->open_time,
                    'close_time' => $hours->close_time,
                    'is_closed' => $hours->is_closed
                ];
            }),
            'categories' => $this->categories->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'icon' => $category->icon
                ];
            }),
            'settings' => [
                'currency' => $this->currency,
                'timezone' => $this->timezone,
                'language' => $this->language,
                'tax_rate' => $this->tax_rate,
                'shipping_fee' => $this->shipping_fee,
                'minimum_order_amount' => $this->minimum_order_amount
            ],
            'features' => [
                'has_delivery' => $this->has_delivery,
                'has_pickup' => $this->has_pickup,
                'has_dine_in' => $this->has_dine_in,
                'has_reservations' => $this->has_reservations,
                'has_loyalty_program' => $this->has_loyalty_program
            ],
            'stats' => [
                'total_products' => $this->products->count(),
                'total_orders' => $this->orders->count(),
                'total_reviews' => $this->reviews->count(),
                'average_rating' => $this->reviews->avg('rating'),
                'total_customers' => $this->customers->count(),
                'total_staff' => $this->staff->count()
            ],
            'loyalty_program' => $this->whenLoaded('loyaltyProgram', function () {
                return new LoyaltyProgramResource($this->loyaltyProgram);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 