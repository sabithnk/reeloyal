<?php

namespace App\Services;

use App\Models\Resource;
use App\Models\SearchIndex;
use Illuminate\Support\Collection;

class ResourceSearchService
{
    public function search(string $query, array $filters = []): Collection
    {
        $searchQuery = Resource::query()
            ->with(['category', 'type'])
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('content', 'like', "%{$query}%");
            });

        // Apply filters
        if (isset($filters['category_id'])) {
            $searchQuery->where('category_id', $filters['category_id']);
        }

        if (isset($filters['type'])) {
            $searchQuery->where('type', $filters['type']);
        }

        if (isset($filters['is_mandatory'])) {
            $searchQuery->where('is_mandatory', $filters['is_mandatory']);
        }

        if (isset($filters['min_rating'])) {
            $searchQuery->where('rating', '>=', $filters['min_rating']);
        }

        // Apply access control
        $searchQuery->where(function ($q) {
            $q->where('is_public', true)
                ->orWhereHas('accessGroups', function ($q) {
                    $q->whereIn('id', auth()->user()->groups->pluck('id'));
                });
        });

        return $searchQuery->get()->map(function ($resource) {
            return [
                'id' => $resource->id,
                'title' => $resource->title,
                'description' => $resource->description,
                'type' => $resource->type,
                'category' => $resource->category ? [
                    'id' => $resource->category->id,
                    'name' => $resource->category->name,
                ] : null,
                'rating' => $resource->rating,
                'is_mandatory' => $resource->is_mandatory,
                'is_public' => $resource->is_public,
                'file_url' => $resource->file_url,
                'thumbnail_url' => $resource->thumbnail_url,
                'quick_actions' => $this->getQuickActions($resource),
            ];
        });
    }

    protected function getQuickActions(Resource $resource): array
    {
        $actions = [
            [
                'type' => 'view_resource',
                'label' => 'View Resource',
                'url' => "/resources/{$resource->id}",
            ],
        ];

        if (auth()->check()) {
            $actions[] = [
                'type' => 'mark_complete',
                'label' => 'Mark as Complete',
                'url' => "/resources/{$resource->id}/complete",
            ];
        }

        return $actions;
    }
} 