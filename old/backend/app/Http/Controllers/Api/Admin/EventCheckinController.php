<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\CheckInRequest;
use App\Http\Resources\EventAttendanceResource;
use App\Http\Resources\EventRegistrationResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;

class EventCheckinController extends Controller
{
    protected $attendanceService;

    public function __construct(EventAttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Get check-in interface data
     */
    public function getCheckInInterface(Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $registrations = $event->registrations()
            ->with(['user', 'ticketTier'])
            ->where('status', EventRegistration::STATUS_CONFIRMED)
            ->get();

        return response()->json([
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'start_time' => $event->start_time,
                'location' => $event->location_address
            ],
            'registrations' => EventRegistrationResource::collection($registrations),
            'statistics' => [
                'total_registered' => $registrations->count(),
                'checked_in' => $event->attendances()->where('status', 'attended')->count(),
                'no_show' => $event->attendances()->where('status', 'no_show')->count()
            ]
        ]);
    }

    /**
     * Check in with QR code
     */
    public function checkInWithQR(CheckInRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $attendance = $this->attendanceService->checkInWithQR(
            $event,
            $request->input('qr_data'),
            $request->user()
        );

        return response()->json([
            'message' => 'Check-in successful',
            'attendance' => new EventAttendanceResource($attendance)
        ]);
    }

    /**
     * Check in manually
     */
    public function checkInManually(CheckInRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $attendance = $this->attendanceService->checkInManually(
            $event,
            $request->user('user_id'),
            $request->user(),
            $request->input('status', 'attended')
        );

        return response()->json([
            'message' => 'Check-in successful',
            'attendance' => new EventAttendanceResource($attendance)
        ]);
    }

    /**
     * Get attendance list
     */
    public function getAttendanceList(Event $event, Request $request): AnonymousResourceCollection
    {
        $this->authorize('manage', $event);

        $attendances = $event->attendances()
            ->with(['user', 'checkedInBy'])
            ->when($request->input('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->input('check_in_method'), function ($query, $method) {
                $query->where('check_in_method', $method);
            })
            ->when($request->input('date'), function ($query, $date) {
                $query->whereDate('check_in_time', $date);
            })
            ->orderBy('check_in_time', 'desc')
            ->paginate($request->input('per_page', 15));

        return EventAttendanceResource::collection($attendances);
    }

    /**
     * Get attendance statistics
     */
    public function getAttendanceStatistics(Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $statistics = $this->attendanceService->getEventAttendanceStatistics($event);

        return response()->json($statistics);
    }

    /**
     * Get check-in method breakdown
     */
    public function getCheckInMethodBreakdown(Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $breakdown = $event->attendances()
            ->select('check_in_method', \DB::raw('count(*) as count'))
            ->groupBy('check_in_method')
            ->get()
            ->pluck('count', 'check_in_method');

        return response()->json($breakdown);
    }

    /**
     * Get hourly check-in breakdown
     */
    public function getHourlyCheckInBreakdown(Event $event): JsonResponse
    {
        $this->authorize('manage', $event);

        $breakdown = $event->attendances()
            ->select(\DB::raw('HOUR(check_in_time) as hour'), \DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->pluck('count', 'hour');

        return response()->json($breakdown);
    }

    /**
     * Get chapter attendance statistics
     */
    public function getChapterAttendanceStatistics(Chapter $chapter, Request $request): JsonResponse
    {
        $this->authorize('manage', $chapter);

        $statistics = $this->attendanceService->getChapterAttendanceStatistics(
            $chapter,
            $request->all()
        );

        return response()->json($statistics);
    }
} 