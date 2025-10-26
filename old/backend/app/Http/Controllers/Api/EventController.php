<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\RegisterForEventRequest;
use App\Http\Requests\Event\CancelRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\EventRegistrationResource;
use App\Http\Resources\EventTicketTierResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventService;
use App\Services\EventRegistrationService;
use App\Services\CalendarSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    protected $eventService;
    protected $registrationService;
    protected $calendarService;

    public function __construct(
        EventService $eventService,
        EventRegistrationService $registrationService,
        CalendarSyncService $calendarService
    ) {
        $this->eventService = $eventService;
        $this->registrationService = $registrationService;
        $this->calendarService = $calendarService;
    }

    /**
     * Get all events
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $events = $this->eventService->getUserEvents(
            $request->user(),
            $request->all()
        );

        return EventResource::collection($events);
    }

    /**
     * Get event details
     */
    public function show(Event $event): EventResource
    {
        $this->authorize('view', $event);
        return new EventResource($event->load(['eventType', 'chapter', 'region', 'ticketTiers']));
    }

    /**
     * Get event ticket tiers
     */
    public function getTicketTiers(Event $event): AnonymousResourceCollection
    {
        $this->authorize('view', $event);
        return EventTicketTierResource::collection($event->ticketTiers()->available()->get());
    }

    /**
     * Register for an event
     */
    public function register(RegisterForEventRequest $request, Event $event): JsonResponse
    {
        $this->authorize('register', $event);

        $registration = $this->registrationService->registerUser(
            $event,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Successfully registered for event',
            'registration' => new EventRegistrationResource($registration)
        ]);
    }

    /**
     * Cancel event registration
     */
    public function cancelRegistration(CancelRegistrationRequest $request, EventRegistration $registration): JsonResponse
    {
        $this->authorize('cancel', $registration);

        $this->registrationService->cancelRegistration(
            $registration,
            $request->user(),
            $request->input('reason')
        );

        return response()->json([
            'message' => 'Registration cancelled successfully'
        ]);
    }

    /**
     * Get user's event registrations
     */
    public function myRegistrations(Request $request): AnonymousResourceCollection
    {
        $registrations = $this->registrationService->getUserRegistrations(
            $request->user(),
            $request->all()
        );

        return EventRegistrationResource::collection($registrations);
    }

    /**
     * Add event to calendar
     */
    public function addToCalendar(Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        $calendarEvent = $this->calendarService->createEvent([
            'title' => $event->name,
            'description' => $event->description,
            'start_time' => $event->start_time,
            'end_time' => $event->end_time,
            'location' => $event->location_address,
            'metadata' => [
                'event_id' => $event->id,
                'type' => 'reeloyal_event'
            ]
        ]);

        return response()->json([
            'message' => 'Event added to calendar successfully',
            'calendar_event' => $calendarEvent
        ]);
    }

    /**
     * Get event types
     */
    public function getEventTypes(): JsonResponse
    {
        $types = EventType::active()->get();
        return response()->json($types);
    }

    /**
     * Get upcoming events
     */
    public function getUpcomingEvents(Request $request): AnonymousResourceCollection
    {
        $events = $this->eventService->getUserEvents(
            $request->user(),
            array_merge($request->all(), ['status' => 'published'])
        );

        return EventResource::collection($events);
    }

    /**
     * Get past events
     */
    public function getPastEvents(Request $request): AnonymousResourceCollection
    {
        $events = $this->eventService->getUserEvents(
            $request->user(),
            array_merge($request->all(), ['status' => 'completed'])
        );

        return EventResource::collection($events);
    }

    /**
     * Get chapter events
     */
    public function getChapterEvents(Request $request, Chapter $chapter): AnonymousResourceCollection
    {
        $this->authorize('view', $chapter);

        $events = $this->eventService->getUserEvents(
            $request->user(),
            array_merge($request->all(), ['chapter_id' => $chapter->id])
        );

        return EventResource::collection($events);
    }

    /**
     * Get region events
     */
    public function getRegionEvents(Request $request, Region $region): AnonymousResourceCollection
    {
        $this->authorize('view', $region);

        $events = $this->eventService->getUserEvents(
            $request->user(),
            array_merge($request->all(), ['region_id' => $region->id])
        );

        return EventResource::collection($events);
    }
} 