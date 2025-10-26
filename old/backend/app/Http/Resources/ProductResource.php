<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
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
            'business_id' => $this->business_id,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name
            ],
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'stock_quantity' => $this->stock_quantity,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'images' => $this->images,
            'variants' => $this->variants->map(function ($variant) {
                return [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'price' => $variant->price,
                    'stock_quantity' => $variant->stock_quantity,
                    'sku' => $variant->sku
                ];
            }),
            'attributes' => $this->attributes,
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'reviews' => $this->whenLoaded('reviews', function () {
                return $this->reviews->map(function ($review) {
                    return [
                        'id' => $review->id,
                        'user' => [
                            'id' => $review->user->id,
                            'name' => $review->user->name,
                            'avatar' => $review->user->avatar
                        ],
                        'rating' => $review->rating,
                        'comment' => $review->comment,
                        'images' => $review->images,
                        'created_at' => $review->created_at
                    ];
                });
            }),
            'average_rating' => $this->reviews()->avg('rating'),
            'total_reviews' => $this->reviews()->count(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 