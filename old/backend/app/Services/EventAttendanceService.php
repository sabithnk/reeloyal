<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventAttendance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EventAttendanceService
{
    /**
     * Check in a user using QR code
     */
    public function checkInWithQR(Event $event, string $qrData, User $checkedInBy): EventAttendance
    {
        return DB::transaction(function () use ($event, $qrData, $checkedInBy) {
            // Decode QR data
            $data = json_decode($qrData, true);
            if (!$data || !isset($data['registration_id'])) {
                throw new \Exception('Invalid QR code data.');
            }

            // Get registration
            $registration = $event->registrations()
                ->where('id', $data['registration_id'])
                ->where('status', EventRegistration::STATUS_CONFIRMED)
                ->firstOrFail();

            // Check if already checked in
            if ($registration->isAttended()) {
                throw new \Exception('User is already checked in.');
            }

            // Create attendance record
            $attendance = $this->createAttendanceRecord($registration, $checkedInBy, 'qr');

            // Update registration status
            $registration->update([
                'status' => EventRegistration::STATUS_ATTENDED,
                'check_in_time' => now(),
                'check_in_by_user_id' => $checkedInBy->id
            ]);

            return $attendance;
        });
    }

    /**
     * Check in a user manually
     */
    public function checkInManually(Event $event, User $user, User $checkedInBy, string $status = 'attended'): EventAttendance
    {
        return DB::transaction(function () use ($event, $user, $checkedInBy, $status) {
            // Get registration
            $registration = $event->registrations()
                ->where('user_id', $user->id)
                ->where('status', EventRegistration::STATUS_CONFIRMED)
                ->firstOrFail();

            // Check if already checked in
            if ($registration->isAttended()) {
                throw new \Exception('User is already checked in.');
            }

            // Create attendance record
            $attendance = $this->createAttendanceRecord($registration, $checkedInBy, 'manual', $status);

            // Update registration status
            $registration->update([
                'status' => $status === 'attended' ? EventRegistration::STATUS_ATTENDED : EventRegistration::STATUS_NO_SHOW,
                'check_in_time' => now(),
                'check_in_by_user_id' => $checkedInBy->id
            ]);

            return $attendance;
        });
    }

    /**
     * Create attendance record
     */
    protected function createAttendanceRecord(
        EventRegistration $registration,
        User $checkedInBy,
        string $method,
        string $status = 'attended'
    ): EventAttendance {
        return EventAttendance::create([
            'event_id' => $registration->event_id,
            'registration_id' => $registration->id,
            'user_id' => $registration->user_id,
            'check_in_time' => now(),
            'check_in_method' => $method,
            'check_in_by_user_id' => $checkedInBy->id,
            'status' => $status
        ]);
    }

    /**
     * Get event attendance statistics
     */
    public function getEventAttendanceStatistics(Event $event): array
    {
        return [
            'total_registrations' => $event->registrations()->count(),
            'total_attended' => $event->attendances()->where('status', 'attended')->count(),
            'total_no_show' => $event->attendances()->where('status', 'no_show')->count(),
            'total_late' => $event->attendances()->where('status', 'late')->count(),
            'total_left_early' => $event->attendances()->where('status', 'left_early')->count(),
            'attendance_rate' => $this->calculateAttendanceRate($event),
            'check_in_methods' => $this->getCheckInMethodBreakdown($event),
            'hourly_breakdown' => $this->getHourlyCheckInBreakdown($event)
        ];
    }

    /**
     * Calculate attendance rate
     */
    protected function calculateAttendanceRate(Event $event): float
    {
        $totalConfirmed = $event->registrations()
            ->where('status', EventRegistration::STATUS_CONFIRMED)
            ->count();

        if ($totalConfirmed === 0) {
            return 0;
        }

        $totalAttended = $event->attendances()
            ->where('status', 'attended')
            ->count();

        return ($totalAttended / $totalConfirmed) * 100;
    }

    /**
     * Get check-in method breakdown
     */
    protected function getCheckInMethodBreakdown(Event $event): array
    {
        return $event->attendances()
            ->select('check_in_method', DB::raw('count(*) as count'))
            ->groupBy('check_in_method')
            ->get()
            ->pluck('count', 'check_in_method')
            ->toArray();
    }

    /**
     * Get hourly check-in breakdown
     */
    protected function getHourlyCheckInBreakdown(Event $event): array
    {
        return $event->attendances()
            ->select(DB::raw('HOUR(check_in_time) as hour'), DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->pluck('count', 'hour')
            ->toArray();
    }

    /**
     * Get chapter attendance statistics
     */
    public function getChapterAttendanceStatistics(Chapter $chapter, array $filters = []): array
    {
        $query = $chapter->events()
            ->when(isset($filters['start_date']), function ($query) use ($filters) {
                $query->where('start_time', '>=', $filters['start_date']);
            })
            ->when(isset($filters['end_date']), function ($query) use ($filters) {
                $query->where('end_time', '<=', $filters['end_date']);
            });

        $events = $query->get();

        return [
            'total_events' => $events->count(),
            'total_registrations' => $events->sum(function ($event) {
                return $event->registrations()->count();
            }),
            'total_attended' => $events->sum(function ($event) {
                return $event->attendances()->where('status', 'attended')->count();
            }),
            'average_attendance_rate' => $events->avg(function ($event) {
                return $this->calculateAttendanceRate($event);
            }),
            'event_type_breakdown' => $this->getEventTypeAttendanceBreakdown($events)
        ];
    }

    /**
     * Get event type attendance breakdown
     */
    protected function getEventTypeAttendanceBreakdown($events): array
    {
        return $events->groupBy('event_type_id')
            ->map(function ($typeEvents) {
                $totalRegistrations = $typeEvents->sum(function ($event) {
                    return $event->registrations()->count();
                });
                $totalAttended = $typeEvents->sum(function ($event) {
                    return $event->attendances()->where('status', 'attended')->count();
                });

                return [
                    'type_name' => $typeEvents->first()->eventType->name,
                    'total_events' => $typeEvents->count(),
                    'total_registrations' => $totalRegistrations,
                    'total_attended' => $totalAttended,
                    'attendance_rate' => $totalRegistrations > 0 ? ($totalAttended / $totalRegistrations) * 100 : 0
                ];
            })
            ->values()
            ->toArray();
    }
} 