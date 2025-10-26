<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffResource extends JsonResource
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
                'phone' => $this->user->phone,
                'avatar' => $this->user->avatar
            ],
            'role' => $this->role,
            'permissions' => $this->permissions,
            'status' => $this->status,
            'joined_at' => $this->joined_at,
            'commission_rate' => $this->commission_rate,
            'salary' => $this->salary,
            'bank_details' => $this->bank_details,
            'emergency_contact' => $this->emergency_contact,
            'documents' => $this->documents->map(function ($document) {
                return [
                    'id' => $document->id,
                    'name' => $document->name,
                    'path' => $document->path,
                    'mime_type' => $document->mime_type,
                    'size' => $document->size
                ];
            }),
            'performance' => [
                'total_orders' => $this->orders->count(),
                'total_sales' => $this->orders->sum('total'),
                'average_rating' => $this->reviews->avg('rating'),
                'total_reviews' => $this->reviews->count(),
                'attendance_rate' => $this->attendance_rate,
                'last_active' => $this->last_active
            ],
            'schedule' => $this->whenLoaded('schedule', function () {
                return $this->schedule->map(function ($shift) {
                    return [
                        'id' => $shift->id,
                        'day' => $shift->day,
                        'start_time' => $shift->start_time,
                        'end_time' => $shift->end_time,
                        'is_break' => $shift->is_break
                    ];
                });
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 