<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Member;
use App\Models\Chapter;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class EventService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $data['created_by'] = Auth::id();
            $data['updated_by'] = Auth::id();
            
            return Event::create($data);
        });
    }

    public function update(Event $event, array $data)
    {
        return DB::transaction(function () use ($event, $data) {
            $data['updated_by'] = Auth::id();
            
            $event->update($data);
            return $event->fresh();
        });
    }

    public function delete(Event $event)
    {
        return DB::transaction(function () use ($event) {
            $event->delete();
        });
    }

    public function registerAttendee(Event $event, Member $member)
    {
        if (!$event->can_register) {
            throw new \Exception('Event registration is not available');
        }

        if ($event->attendees()->where('member_id', $member->id)->exists()) {
            throw new \Exception('Member is already registered for this event');
        }

        return DB::transaction(function () use ($event, $member) {
            $event->attendees()->attach($member->id, [
                'status' => 'registered',
                'registered_at' => now()
            ]);

            return $event->fresh();
        });
    }

    public function updateAttendeeStatus(Event $event, Member $member, string $status)
    {
        if (!in_array($status, ['registered', 'attended', 'cancelled', 'no_show'])) {
            throw new \Exception('Invalid status');
        }

        return DB::transaction(function () use ($event, $member, $status) {
            $event->attendees()->updateExistingPivot($member->id, [
                'status' => $status,
                'attended_at' => $status === 'attended' ? now() : null
            ]);

            return $event->fresh();
        });
    }

    public function markAttendance(Event $event, array $attendeeIds)
    {
        return DB::transaction(function () use ($event, $attendeeIds) {
            $event->attendees()
                ->whereIn('member_id', $attendeeIds)
                ->update([
                    'status' => 'attended',
                    'attended_at' => now()
                ]);

            if ($event->attendees()->where('status', 'registered')->count() === 0) {
                $event->update(['status' => 'completed']);
            }

            return $event->fresh();
        });
    }

    public function cancelEvent(Event $event, string $reason = null)
    {
        return DB::transaction(function () use ($event, $reason) {
            $event->update([
                'status' => 'cancelled',
                'updated_by' => Auth::id()
            ]);

            // Notify registered attendees
            $event->attendees()
                ->where('status', 'registered')
                ->each(function ($attendee) use ($event, $reason) {
                    // TODO: Implement notification system
                });

            return $event->fresh();
        });
    }

    public function getUpcomingEvents(Chapter $chapter)
    {
        return $chapter->events()
            ->upcoming()
            ->with(['creator', 'attendees'])
            ->latest('start_date')
            ->get();
    }

    public function getPastEvents(Chapter $chapter)
    {
        return $chapter->events()
            ->past()
            ->with(['creator', 'attendees'])
            ->latest('start_date')
            ->get();
    }

    public function getEventStats(Chapter $chapter)
    {
        $totalEvents = $chapter->events()->count();
        $upcomingEvents = $chapter->events()->upcoming()->count();
        $pastEvents = $chapter->events()->past()->count();
        $totalAttendees = $chapter->events()
            ->whereHas('attendees', function ($query) {
                $query->where('status', 'attended');
            })
            ->count();

        $averageAttendance = $totalEvents > 0 
            ? round($totalAttendees / $totalEvents, 2)
            : 0;

        $eventsByType = $chapter->events()
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->get()
            ->pluck('count', 'type')
            ->toArray();

        return [
            'total_events' => $totalEvents,
            'upcoming_events' => $upcomingEvents,
            'past_events' => $pastEvents,
            'total_attendees' => $totalAttendees,
            'average_attendance' => $averageAttendance,
            'events_by_type' => $eventsByType
        ];
    }

    public function searchEvents(Chapter $chapter, string $query)
    {
        return $chapter->events()
            ->search($query)
            ->with(['creator', 'attendees'])
            ->latest('start_date')
            ->get();
    }

    public function getEventTypes()
    {
        return [
            'meeting' => 'Meeting',
            'workshop' => 'Workshop',
            'social' => 'Social',
            'conference' => 'Conference',
            'training' => 'Training'
        ];
    }

    public function getEventStatuses()
    {
        return [
            'draft' => 'Draft',
            'active' => 'Active',
            'cancelled' => 'Cancelled',
            'completed' => 'Completed'
        ];
    }

    /**
     * Create a new event
     */
    public function createEvent(array $data, User $creator): Event
    {
        return DB::transaction(function () use ($data, $creator) {
            // Create the event
            $event = Event::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'event_type_id' => $data['event_type_id'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'location_address' => $data['location_address'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'capacity' => $data['capacity'],
                'registration_start' => $data['registration_start'],
                'registration_end' => $data['registration_end'],
                'visibility' => $data['visibility'],
                'status' => Event::STATUS_DRAFT,
                'chapter_id' => $data['chapter_id'] ?? null,
                'region_id' => $data['region_id'] ?? null,
                'created_by_user_id' => $creator->id,
                'metadata' => $data['metadata'] ?? null
            ]);

            // Create ticket tiers if provided
            if (isset($data['ticket_tiers'])) {
                foreach ($data['ticket_tiers'] as $tierData) {
                    $event->ticketTiers()->create([
                        'name' => $tierData['name'],
                        'description' => $tierData['description'] ?? null,
                        'price' => $tierData['price'],
                        'capacity' => $tierData['capacity'],
                        'available_from' => $tierData['available_from'] ?? null,
                        'available_until' => $tierData['available_until'] ?? null,
                        'is_active' => true,
                        'metadata' => $tierData['metadata'] ?? null
                    ]);
                }
            }

            return $event;
        });
    }

    /**
     * Update an existing event
     */
    public function updateEvent(Event $event, array $data): Event
    {
        return DB::transaction(function () use ($event, $data) {
            // Update event details
            $event->update([
                'name' => $data['name'] ?? $event->name,
                'description' => $data['description'] ?? $event->description,
                'event_type_id' => $data['event_type_id'] ?? $event->event_type_id,
                'start_time' => $data['start_time'] ?? $event->start_time,
                'end_time' => $data['end_time'] ?? $event->end_time,
                'location_address' => $data['location_address'] ?? $event->location_address,
                'latitude' => $data['latitude'] ?? $event->latitude,
                'longitude' => $data['longitude'] ?? $event->longitude,
                'capacity' => $data['capacity'] ?? $event->capacity,
                'registration_start' => $data['registration_start'] ?? $event->registration_start,
                'registration_end' => $data['registration_end'] ?? $event->registration_end,
                'visibility' => $data['visibility'] ?? $event->visibility,
                'chapter_id' => $data['chapter_id'] ?? $event->chapter_id,
                'region_id' => $data['region_id'] ?? $event->region_id,
                'metadata' => $data['metadata'] ?? $event->metadata
            ]);

            // Update ticket tiers if provided
            if (isset($data['ticket_tiers'])) {
                // Delete removed tiers
                $existingTierIds = $event->ticketTiers->pluck('id')->toArray();
                $newTierIds = collect($data['ticket_tiers'])
                    ->pluck('id')
                    ->filter()
                    ->toArray();
                $tiersToDelete = array_diff($existingTierIds, $newTierIds);
                
                if (!empty($tiersToDelete)) {
                    $event->ticketTiers()->whereIn('id', $tiersToDelete)->delete();
                }

                // Update or create tiers
                foreach ($data['ticket_tiers'] as $tierData) {
                    if (isset($tierData['id'])) {
                        $event->ticketTiers()->where('id', $tierData['id'])->update([
                            'name' => $tierData['name'],
                            'description' => $tierData['description'] ?? null,
                            'price' => $tierData['price'],
                            'capacity' => $tierData['capacity'],
                            'available_from' => $tierData['available_from'] ?? null,
                            'available_until' => $tierData['available_until'] ?? null,
                            'is_active' => $tierData['is_active'] ?? true,
                            'metadata' => $tierData['metadata'] ?? null
                        ]);
                    } else {
                        $event->ticketTiers()->create([
                            'name' => $tierData['name'],
                            'description' => $tierData['description'] ?? null,
                            'price' => $tierData['price'],
                            'capacity' => $tierData['capacity'],
                            'available_from' => $tierData['available_from'] ?? null,
                            'available_until' => $tierData['available_until'] ?? null,
                            'is_active' => true,
                            'metadata' => $tierData['metadata'] ?? null
                        ]);
                    }
                }
            }

            return $event->fresh();
        });
    }

    /**
     * Publish an event
     */
    public function publishEvent(Event $event): Event
    {
        if ($event->status !== Event::STATUS_DRAFT) {
            throw new \Exception('Only draft events can be published.');
        }

        $event->update(['status' => Event::STATUS_PUBLISHED]);
        return $event;
    }

    /**
     * Get events with filters
     */
    public function getEvents(array $filters = []): LengthAwarePaginator
    {
        $query = Event::query()
            ->with(['eventType', 'chapter', 'region', 'ticketTiers'])
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['type']), function ($query) use ($filters) {
                $query->where('event_type_id', $filters['type']);
            })
            ->when(isset($filters['chapter']), function ($query) use ($filters) {
                $query->where('chapter_id', $filters['chapter']);
            })
            ->when(isset($filters['region']), function ($query) use ($filters) {
                $query->where('region_id', $filters['region']);
            })
            ->when(isset($filters['search']), function ($query) use ($filters) {
                $query->where(function ($q) use ($filters) {
                    $q->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('description', 'like', "%{$filters['search']}%");
                });
            })
            ->when(isset($filters['start_date']), function ($query) use ($filters) {
                $query->where('start_time', '>=', $filters['start_date']);
            })
            ->when(isset($filters['end_date']), function ($query) use ($filters) {
                $query->where('end_time', '<=', $filters['end_date']);
            })
            ->when(isset($filters['visibility']), function ($query) use ($filters) {
                $query->where('visibility', $filters['visibility']);
            });

        return $query->orderBy('start_time', 'asc')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get events for a specific user
     */
    public function getUserEvents(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Event::query()
            ->with(['eventType', 'chapter', 'region', 'ticketTiers'])
            ->where(function ($query) use ($user) {
                $query->where('visibility', Event::VISIBILITY_PUBLIC)
                    ->orWhere(function ($q) use ($user) {
                        $q->where('visibility', Event::VISIBILITY_CHAPTER)
                            ->whereIn('chapter_id', $user->chapters->pluck('id'));
                    })
                    ->orWhere(function ($q) use ($user) {
                        $q->where('visibility', Event::VISIBILITY_REGION)
                            ->whereIn('region_id', $user->regions->pluck('id'));
                    });
            })
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['type']), function ($query) use ($filters) {
                $query->where('event_type_id', $filters['type']);
            })
            ->when(isset($filters['search']), function ($query) use ($filters) {
                $query->where(function ($q) use ($filters) {
                    $q->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('description', 'like', "%{$filters['search']}%");
                });
            });

        return $query->orderBy('start_time', 'asc')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get event statistics
     */
    public function getEventStatistics(Event $event): array
    {
        return [
            'total_registrations' => $event->registrations()->count(),
            'confirmed_registrations' => $event->registrations()->where('status', 'confirmed')->count(),
            'attended_count' => $event->attendances()->where('status', 'attended')->count(),
            'no_show_count' => $event->attendances()->where('status', 'no_show')->count(),
            'revenue' => $event->registrations()
                ->where('payment_status', 'paid')
                ->sum('amount_paid'),
            'refunded_amount' => $event->registrations()
                ->where('refund_status', 'processed')
                ->sum('refund_amount'),
            'ticket_tier_stats' => $event->ticketTiers->map(function ($tier) {
                return [
                    'tier_id' => $tier->id,
                    'tier_name' => $tier->name,
                    'total_sold' => $tier->registrations()->count(),
                    'revenue' => $tier->registrations()
                        ->where('payment_status', 'paid')
                        ->sum('amount_paid')
                ];
            })
        ];
    }

    /**
     * Get chapter event statistics
     */
    public function getChapterEventStatistics(Chapter $chapter, array $filters = []): array
    {
        $query = $chapter->events()
            ->when(isset($filters['start_date']), function ($query) use ($filters) {
                $query->where('start_time', '>=', $filters['start_date']);
            })
            ->when(isset($filters['end_date']), function ($query) use ($filters) {
                $query->where('end_time', '<=', $filters['end_date']);
            });

        return [
            'total_events' => $query->count(),
            'total_registrations' => $query->withCount('registrations')->get()->sum('registrations_count'),
            'total_revenue' => $query->withSum('registrations', 'amount_paid')->get()->sum('registrations_sum_amount_paid'),
            'average_attendance' => $query->withCount('attendances')->get()->avg('attendances_count'),
            'event_type_breakdown' => $query->with('eventType')
                ->get()
                ->groupBy('event_type_id')
                ->map(function ($events) {
                    return [
                        'type_name' => $events->first()->eventType->name,
                        'count' => $events->count(),
                        'registrations' => $events->sum(function ($event) {
                            return $event->registrations()->count();
                        })
                    ];
                })
        ];
    }

    /**
     * Get region event statistics
     */
    public function getRegionEventStatistics(Region $region, array $filters = []): array
    {
        $query = $region->events()
            ->when(isset($filters['start_date']), function ($query) use ($filters) {
                $query->where('start_time', '>=', $filters['start_date']);
            })
            ->when(isset($filters['end_date']), function ($query) use ($filters) {
                $query->where('end_time', '<=', $filters['end_date']);
            });

        return [
            'total_events' => $query->count(),
            'total_registrations' => $query->withCount('registrations')->get()->sum('registrations_count'),
            'total_revenue' => $query->withSum('registrations', 'amount_paid')->get()->sum('registrations_sum_amount_paid'),
            'average_attendance' => $query->withCount('attendances')->get()->avg('attendances_count'),
            'chapter_breakdown' => $query->with('chapter')
                ->get()
                ->groupBy('chapter_id')
                ->map(function ($events) {
                    return [
                        'chapter_name' => $events->first()->chapter->name,
                        'count' => $events->count(),
                        'registrations' => $events->sum(function ($event) {
                            return $event->registrations()->count();
                        })
                    ];
                })
        ];
    }
} 