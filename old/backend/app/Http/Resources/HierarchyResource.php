<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class HierarchyResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'parent_business_id' => $this->parent_business_id,
            'child_business_id' => $this->child_business_id,
            'relationship_type' => $this->relationship_type,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'settings' => $this->settings,
            'approved_at' => $this->approved_at,
            'approved_by' => $this->approved_by,
            'parent_business' => new BusinessResource($this->whenLoaded('parentBusiness')),
            'child_business' => new BusinessResource($this->whenLoaded('childBusiness')),
            'approver' => new UserResource($this->whenLoaded('approver')),
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
} 