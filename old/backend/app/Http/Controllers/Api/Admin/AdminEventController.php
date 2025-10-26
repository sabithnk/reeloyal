<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\CreateEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Requests\Event\CreateEventTypeRequest;
use App\Http\Requests\Event\UpdateEventTypeRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventRegistrationResource;
use App\Http\Resources\EventTypeResource;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Chapter;
use App\Models\Region;
use App\Services\EventService;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class AdminEventController extends Controller
{
    protected $eventService;
    protected $registrationService;

    public function __construct(
        EventService $eventService,
        EventRegistrationService $registrationService
    ) {
        $this->eventService = $eventService;
        $this->registrationService = $registrationService;
    }

    /**
     * Get all events
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $events = $this->eventService->getEvents($request->all());
        return EventResource::collection($events);
    }

    /**
     * Create a new event
     */
    public function store(CreateEventRequest $request): JsonResponse
    {
        $event = $this->eventService->createEvent(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Event created successfully',
            'event' => new EventResource($event)
        ], 201);
    }

    /**
     * Get event details
     */
    public function show(Event $event): EventResource
    {
        return new EventResource($event->load(['eventType', 'chapter', 'region', 'ticketTiers']));
    }

    /**
     * Update event
     */
    public function update(UpdateEventRequest $request, Event $event): JsonResponse
    {
        $event = $this->eventService->updateEvent(
            $event,
            $request->validated()
        );

        return response()->json([
            'message' => 'Event updated successfully',
            'event' => new EventResource($event)
        ]);
    }

    /**
     * Publish event
     */
    public function publish(Event $event): JsonResponse
    {
        $event = $this->eventService->publishEvent($event);

        return response()->json([
            'message' => 'Event published successfully',
            'event' => new EventResource($event)
        ]);
    }

    /**
     * Cancel event
     */
    public function cancel(Request $request, Event $event): JsonResponse
    {
        $event = $this->eventService->cancelEvent(
            $event,
            $request->input('reason')
        );

        return response()->json([
            'message' => 'Event cancelled successfully',
            'event' => new EventResource($event)
        ]);
    }

    /**
     * Get event registrations
     */
    public function getRegistrations(Event $event, Request $request): AnonymousResourceCollection
    {
        $registrations = $event->registrations()
            ->with(['user', 'ticketTier'])
            ->when($request->input('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->input('payment_status'), function ($query, $status) {
                $query->where('payment_status', $status);
            })
            ->paginate($request->input('per_page', 15));

        return EventRegistrationResource::collection($registrations);
    }

    /**
     * Get event statistics
     */
    public function getStatistics(Event $event): JsonResponse
    {
        $statistics = $this->eventService->getEventStatistics($event);

        return response()->json($statistics);
    }

    /**
     * Get chapter event statistics
     */
    public function getChapterStatistics(Chapter $chapter, Request $request): JsonResponse
    {
        $statistics = $this->eventService->getChapterEventStatistics(
            $chapter,
            $request->all()
        );

        return response()->json($statistics);
    }

    /**
     * Get region event statistics
     */
    public function getRegionStatistics(Region $region, Request $request): JsonResponse
    {
        $statistics = $this->eventService->getRegionEventStatistics(
            $region,
            $request->all()
        );

        return response()->json($statistics);
    }

    /**
     * Get all event types
     */
    public function getEventTypes(): AnonymousResourceCollection
    {
        $types = EventType::all();
        return EventTypeResource::collection($types);
    }

    /**
     * Create event type
     */
    public function createEventType(CreateEventTypeRequest $request): JsonResponse
    {
        $type = EventType::create($request->validated());

        return response()->json([
            'message' => 'Event type created successfully',
            'type' => new EventTypeResource($type)
        ], 201);
    }

    /**
     * Update event type
     */
    public function updateEventType(UpdateEventTypeRequest $request, EventType $type): JsonResponse
    {
        $type->update($request->validated());

        return response()->json([
            'message' => 'Event type updated successfully',
            'type' => new EventTypeResource($type)
        ]);
    }

    /**
     * Delete event type
     */
    public function deleteEventType(EventType $type): JsonResponse
    {
        if ($type->events()->exists()) {
            return response()->json([
                'message' => 'Cannot delete event type that has associated events'
            ], 422);
        }

        $type->delete();

        return response()->json([
            'message' => 'Event type deleted successfully'
        ]);
    }
} 