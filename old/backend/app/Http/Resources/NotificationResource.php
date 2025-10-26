<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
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
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'priority' => $this->priority,
            'status' => $this->status,
            'scheduled_at' => $this->scheduled_at,
            'sent_at' => $this->sent_at,
            'recipients' => $this->recipients->map(function ($recipient) {
                return [
                    'id' => $recipient->id,
                    'user' => [
                        'id' => $recipient->user->id,
                        'name' => $recipient->user->name,
                        'email' => $recipient->user->email
                    ],
                    'read_at' => $recipient->read_at
                ];
            }),
            'channels' => $this->channels,
            'data' => $this->data,
            'attachments' => $this->attachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'name' => $attachment->name,
                    'path' => $attachment->path,
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size
                ];
            }),
            'conditions' => $this->conditions,
            'template' => $this->whenLoaded('template', function () {
                return [
                    'id' => $this->template->id,
                    'name' => $this->template->name,
                    'subject' => $this->template->subject,
                    'body' => $this->template->body
                ];
            }),
            'template_data' => $this->template_data,
            'delivery_status' => [
                'total' => $this->recipients->count(),
                'sent' => $this->recipients->whereNotNull('sent_at')->count(),
                'failed' => $this->recipients->where('status', 'failed')->count(),
                'pending' => $this->recipients->where('status', 'pending')->count()
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'read_at' => $this->read_at,
            'archived_at' => $this->archived_at
        ];
    }
} 