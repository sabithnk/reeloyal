<?php

namespace App\Services;

use App\Models\User;
use App\Models\SearchIndex;
use Illuminate\Support\Collection;

class UserSearchService
{
    protected $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
    }

    public function search(string $query, array $filters = []): Collection
    {
        $searchQuery = User::query()
            ->with(['profile', 'chapter', 'badges'])
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhereHas('profile', function ($q) use ($query) {
                        $q->where('bio', 'like', "%{$query}%")
                            ->orWhere('specialties', 'like', "%{$query}%");
                    });
            });

        // Apply filters
        if (isset($filters['role'])) {
            $searchQuery->where('role', $filters['role']);
        }

        if (isset($filters['chapter_id'])) {
            $searchQuery->where('chapter_id', $filters['chapter_id']);
        }

        if (isset($filters['badge_id'])) {
            $searchQuery->whereHas('badges', function ($q) use ($filters) {
                $q->where('badges.id', $filters['badge_id']);
            });
        }

        if (isset($filters['location_lat']) && isset($filters['location_lon']) && isset($filters['radius_km'])) {
            $searchQuery->whereHas('profile', function ($q) use ($filters) {
                $q->whereRaw($this->locationService->getDistanceQuery(
                    $filters['location_lat'],
                    $filters['location_lon'],
                    'latitude',
                    'longitude'
                ) . ' <= ?', [$filters['radius_km']]);
            });
        }

        // Apply privacy settings
        $searchQuery->where(function ($q) {
            $q->where('profile_visibility', 'public')
                ->orWhere('id', auth()->id());
        });

        return $searchQuery->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'chapter' => $user->chapter ? [
                    'id' => $user->chapter->id,
                    'name' => $user->chapter->name,
                ] : null,
                'badges' => $user->badges->map(fn($badge) => [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'icon' => $badge->icon,
                ]),
                'profile' => [
                    'bio' => $user->profile->bio,
                    'specialties' => $user->profile->specialties,
                    'location' => [
                        'latitude' => $user->profile->latitude,
                        'longitude' => $user->profile->longitude,
                        'formatted_address' => $user->profile->formatted_address,
                    ],
                ],
                'quick_actions' => $this->getQuickActions($user),
            ];
        });
    }

    protected function getQuickActions(User $user): array
    {
        $actions = [
            [
                'type' => 'view_profile',
                'label' => 'View Profile',
                'url' => "/users/{$user->id}",
            ],
        ];

        if (auth()->check() && auth()->id() !== $user->id) {
            $actions[] = [
                'type' => 'message',
                'label' => 'Send Message',
                'url' => "/messages/{$user->id}",
            ];
        }

        return $actions;
    }
} 