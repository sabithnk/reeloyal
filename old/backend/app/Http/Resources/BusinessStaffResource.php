<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BusinessStaffResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
                'avatar' => $this->user->avatar ? asset('storage/' . $this->user->avatar) : null
            ],
            'role' => $this->role,
            'permissions' => $this->permissions,
            'status' => $this->status,
            'joined_at' => $this->joined_at,
            'commission_rate' => $this->commission_rate,
            'salary' => $this->salary,
            'bank_details' => $this->bank_details,
            'emergency_contact' => $this->emergency_contact,
            'documents' => $this->when($this->documents, function () {
                return $this->documents->map(function ($document) {
                    return [
                        'id' => $document->id,
                        'type' => $document->type,
                        'file_path' => asset('storage/' . $document->file_path),
                        'uploaded_at' => $document->created_at
                    ];
                });
            }),
            'performance_metrics' => [
                'total_orders_handled' => $this->total_orders_handled,
                'average_order_value' => $this->average_order_value,
                'customer_satisfaction_score' => $this->customer_satisfaction_score,
                'attendance_rate' => $this->attendance_rate
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 