<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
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
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'avatar' => $this->user->avatar
            ],
            'rating' => $this->rating,
            'comment' => $this->comment,
            'images' => $this->images,
            'helpful_count' => $this->helpfulUsers()->count(),
            'is_helpful' => $this->helpfulUsers()->where('user_id', $request->user()->id)->exists(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 