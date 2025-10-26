<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'content' => $this->content,
            'visibility' => $this->visibility,
            'location' => $this->location,
            'media' => $this->whenLoaded('media', function () {
                return $this->media->map(function ($media) {
                    return [
                        'id' => $media->id,
                        'path' => asset('storage/' . $media->path),
                        'type' => $media->type,
                    ];
                });
            }),
            'tags' => $this->whenLoaded('tags'),
            'likes_count' => $this->likes()->count(),
            'comments_count' => $this->comments()->count(),
            'is_liked' => $this->whenLoaded('likes', function () use ($request) {
                return $this->likes->contains('user_id', $request->user()->id);
            }),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'original_post' => new PostResource($this->whenLoaded('originalPost')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 