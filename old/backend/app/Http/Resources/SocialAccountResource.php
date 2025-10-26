<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SocialAccountResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'platform' => $this->platform,
            'username' => $this->username,
            'followers' => $this->followers,
            'engagement_rate' => $this->engagement_rate,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 