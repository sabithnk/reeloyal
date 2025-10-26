<?php

namespace App\Services;

use App\Models\Event;
use App\Models\SearchIndex;
use Illuminate\Support\Collection;

class EventSearchService
{
    protected $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
    }

    public function search(string $query, array $filters = []): Collection
    {
        $searchQuery = Event::query()
            ->with(['type', 'chapter', 'region'])
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            });

        // Apply filters
        if (isset($filters['type_id'])) {
            $searchQuery->where('type_id', $filters['type_id']);
        }

        if (isset($filters['chapter_id'])) {
            $searchQuery->where('chapter_id', $filters['chapter_id']);
        }

        if (isset($filters['region_id'])) {
            $searchQuery->where('region_id', $filters['region_id']);
        }

        if (isset($filters['date_from'])) {
            $searchQuery->where('start_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $searchQuery->where('end_date', '<=', $filters['date_to']);
        }

        if (isset($filters['is_free'])) {
            $searchQuery->where('is_free', $filters['is_free']);
        }

        if (isset($filters['location_lat']) && isset($filters['location_lon']) && isset($filters['radius_km'])) {
            $searchQuery->whereRaw($this->locationService->getDistanceQuery(
                $filters['location_lat'],
                $filters['location_lon'],
                'latitude',
                'longitude'
            ) . ' <= ?', [$filters['radius_km']]);
        }

        // Apply access control
        $searchQuery->where(function ($q) {
            $q->where('is_public', true)
                ->orWhereHas('accessGroups', function ($q) {
                    $q->whereIn('id', auth()->user()->groups->pluck('id'));
                });
        });

        return $searchQuery->get()->map(function ($event) {
            return [
                'id' => $event->id,
                'name' => $event->name,
                'description' => $event->description,
                'type' => $event->type ? [
                    'id' => $event->type->id,
                    'name' => $event->type->name,
                ] : null,
                'chapter' => $event->chapter ? [
                    'id' => $event->chapter->id,
                    'name' => $event->chapter->name,
                ] : null,
                'region' => $event->region ? [
                    'id' => $event->region->id,
                    'name' => $event->region->name,
                ] : null,
                'start_date' => $event->start_date,
                'end_date' => $event->end_date,
                'is_free' => $event->is_free,
                'is_public' => $event->is_public,
                'location' => [
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                    'formatted_address' => $event->formatted_address,
                ],
                'quick_actions' => $this->getQuickActions($event),
            ];
        });
    }

    protected function getQuickActions(Event $event): array
    {
        $actions = [
            [
                'type' => 'view_event',
                'label' => 'View Event',
                'url' => "/events/{$event->id}",
            ],
        ];

        if (auth()->check() && !$event->is_registered) {
            $actions[] = [
                'type' => 'register',
                'label' => 'Register',
                'url' => "/events/{$event->id}/register",
            ];
        }

        if (auth()->check()) {
            $actions[] = [
                'type' => 'add_to_calendar',
                'label' => 'Add to Calendar',
                'url' => "/events/{$event->id}/calendar",
            ];
        }

        return $actions;
    }
} 