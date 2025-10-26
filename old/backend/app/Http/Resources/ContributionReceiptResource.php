<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ContributionReceiptResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'contribution_id' => $this->contribution_id,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'uploaded_by' => $this->uploaded_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'formatted_file_size' => $this->formatted_file_size,
            'formatted_created_at' => $this->formatted_created_at,
            'formatted_updated_at' => $this->formatted_updated_at,
            'uploaded_by_name' => $this->uploaded_by_name,
            'download_url' => $this->download_url,
            'preview_url' => $this->preview_url,
            'links' => [
                'self' => route('api.contribution-receipts.show', $this->id),
                'download' => route('api.contribution-receipts.download', $this->id),
                'preview' => route('api.contribution-receipts.preview', $this->id),
                'delete' => route('api.contribution-receipts.destroy', $this->id),
            ],
        ];
    }
} 