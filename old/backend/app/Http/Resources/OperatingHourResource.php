<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OperatingHourResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'day_of_week' => $this->day_of_week,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'is_closed' => $this->is_closed,
            'is_24_hours' => $this->is_24_hours,
            'break_times' => $this->break_times,
            'special_hours' => $this->special_hours,
            'notes' => $this->notes,
            'is_open' => $this->is_open,
            'next_opening' => $this->next_opening,
            'next_closing' => $this->next_closing,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 