<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterMeeting;
use App\Models\ChapterAttendance;
use App\Models\ChapterLeaveOfAbsence;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class AttendanceService extends BaseService
{
    protected $notificationService;
    protected $storageService;

    public function __construct(
        NotificationService $notificationService,
        StorageService $storageService
    ) {
        $this->notificationService = $notificationService;
        $this->storageService = $storageService;
    }

    /**
     * Record member attendance
     */
    public function recordAttendance(int $meetingId, int $userId, string $status, ?array $substituteData = null): ChapterAttendance
    {
        try {
            DB::beginTransaction();

            $meeting = ChapterMeeting::findOrFail($meetingId);
            $member = ChapterMember::where('chapter_id', $meeting->chapter_id)
                ->where('user_id', $userId)
                ->firstOrFail();

            // Validate check-in window
            if (!$this->isWithinCheckInWindow($meeting)) {
                throw new \Exception('Outside check-in window');
            }

            // Check if already recorded
            $existing = ChapterAttendance::where('meeting_id', $meetingId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                throw new \Exception('Attendance already recorded');
            }

            // Create attendance record
            $attendance = ChapterAttendance::create([
                'meeting_id' => $meetingId,
                'user_id' => $userId,
                'status' => $status,
                'substitute_id' => $substituteData['substitute_id'] ?? null,
                'substitute_name' => $substituteData['substitute_name'] ?? null,
                'substitute_business' => $substituteData['substitute_business'] ?? null,
                'check_in_time' => now(),
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyAttendanceRecorded($attendance);

            DB::commit();
            return $attendance;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to record attendance: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Record visitor attendance
     */
    public function recordVisitorAttendance(int $meetingId, array $visitorData): ChapterAttendance
    {
        try {
            DB::beginTransaction();

            $meeting = ChapterMeeting::findOrFail($meetingId);

            // Create attendance record for visitor
            $attendance = ChapterAttendance::create([
                'meeting_id' => $meetingId,
                'user_id' => null,
                'status' => 'visitor',
                'visitor_name' => $visitorData['name'],
                'visitor_business' => $visitorData['business'],
                'visitor_email' => $visitorData['email'],
                'visitor_phone' => $visitorData['phone'] ?? null,
                'check_in_time' => now(),
                'created_by' => auth()->id()
            ]);

            // Notify chapter leadership
            $this->notifyVisitorAttendance($attendance);

            DB::commit();
            return $attendance;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to record visitor attendance: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update attendance record
     */
    public function updateAttendance(ChapterAttendance $attendance, array $data): bool
    {
        try {
            DB::beginTransaction();

            $attendance->update([
                'status' => $data['status'] ?? $attendance->status,
                'substitute_id' => $data['substitute_id'] ?? $attendance->substitute_id,
                'substitute_name' => $data['substitute_name'] ?? $attendance->substitute_name,
                'substitute_business' => $data['substitute_business'] ?? $attendance->substitute_business,
                'updated_by' => auth()->id()
            ]);

            // Notify member of update
            $this->notifyAttendanceUpdated($attendance);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update attendance: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Submit Leave of Absence request
     */
    public function submitLeaveOfAbsence(int $userId, int $chapterId, array $data): ChapterLeaveOfAbsence
    {
        try {
            DB::beginTransaction();

            $loa = ChapterLeaveOfAbsence::create([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'reason' => $data['reason'],
                'status' => 'pending',
                'created_by' => $userId
            ]);

            // Notify chapter leadership
            $this->notifyLeaveOfAbsenceRequested($loa);

            DB::commit();
            return $loa;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to submit LOA request: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process Leave of Absence request
     */
    public function processLeaveOfAbsence(ChapterLeaveOfAbsence $loa, string $action, ?string $notes = null): bool
    {
        try {
            DB::beginTransaction();

            $loa->update([
                'status' => $action === 'approve' ? 'approved' : 'rejected',
                'processed_at' => now(),
                'processed_by' => auth()->id(),
                'notes' => $notes
            ]);

            // Notify member
            $this->notifyLeaveOfAbsenceProcessed($loa);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process LOA request: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Upload virtual attendance video
     */
    public function uploadVirtualAttendanceVideo(ChapterAttendance $attendance, $videoFile): bool
    {
        try {
            DB::beginTransaction();

            // Upload video
            $path = $this->storageService->uploadVideo(
                $videoFile,
                'chapter-attendance',
                $attendance->id
            );

            // Update attendance record
            $attendance->update([
                'virtual_attendance_video' => $path,
                'updated_by' => auth()->id()
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to upload virtual attendance video: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get member attendance history
     */
    public function getMemberAttendanceHistory(int $userId, int $chapterId, ?Carbon $startDate = null, ?Carbon $endDate = null): Collection
    {
        $query = ChapterAttendance::with(['meeting'])
            ->whereHas('meeting', function ($q) use ($chapterId) {
                $q->where('chapter_id', $chapterId);
            })
            ->where('user_id', $userId);

        if ($startDate) {
            $query->whereHas('meeting', function ($q) use ($startDate) {
                $q->where('meeting_date', '>=', $startDate);
            });
        }

        if ($endDate) {
            $query->whereHas('meeting', function ($q) use ($endDate) {
                $q->where('meeting_date', '<=', $endDate);
            });
        }

        return $query->get();
    }

    /**
     * Calculate member attendance percentage
     */
    public function calculateAttendancePercentage(int $userId, int $chapterId, int $months = 6): float
    {
        $startDate = now()->subMonths($months);
        
        $totalMeetings = ChapterMeeting::where('chapter_id', $chapterId)
            ->where('meeting_date', '>=', $startDate)
            ->count();

        if ($totalMeetings === 0) {
            return 0;
        }

        $attendedMeetings = ChapterAttendance::whereHas('meeting', function ($q) use ($chapterId, $startDate) {
                $q->where('chapter_id', $chapterId)
                    ->where('meeting_date', '>=', $startDate);
            })
            ->where('user_id', $userId)
            ->whereIn('status', ['present', 'substitute'])
            ->count();

        return ($attendedMeetings / $totalMeetings) * 100;
    }

    /**
     * Find potential substitutes
     */
    public function findPotentialSubstitutes(int $chapterId, Carbon $meetingDate): Collection
    {
        return ChapterMember::with(['user', 'user.business'])
            ->where('chapter_id', $chapterId)
            ->where('status', 'active')
            ->whereDoesntHave('attendance', function ($q) use ($meetingDate) {
                $q->whereHas('meeting', function ($q) use ($meetingDate) {
                    $q->where('meeting_date', $meetingDate);
                });
            })
            ->get();
    }

    /**
     * Check if within check-in window
     */
    protected function isWithinCheckInWindow(ChapterMeeting $meeting): bool
    {
        $now = now();
        $meetingTime = Carbon::parse($meeting->meeting_date);
        
        // Check-in window: 30 minutes before to 15 minutes after meeting start
        return $now->between(
            $meetingTime->copy()->subMinutes(30),
            $meetingTime->copy()->addMinutes(15)
        );
    }

    /**
     * Notify attendance recorded
     */
    protected function notifyAttendanceRecorded(ChapterAttendance $attendance): void
    {
        $this->notificationService->send(
            $attendance->meeting->chapter->leadership->user_id,
            'chapter_attendance_recorded',
            [
                'member_name' => $attendance->user->name,
                'meeting_date' => $attendance->meeting->meeting_date,
                'status' => $attendance->status
            ]
        );
    }

    /**
     * Notify visitor attendance
     */
    protected function notifyVisitorAttendance(ChapterAttendance $attendance): void
    {
        $this->notificationService->send(
            $attendance->meeting->chapter->leadership->user_id,
            'chapter_visitor_attendance',
            [
                'visitor_name' => $attendance->visitor_name,
                'visitor_business' => $attendance->visitor_business,
                'meeting_date' => $attendance->meeting->meeting_date
            ]
        );
    }

    /**
     * Notify attendance updated
     */
    protected function notifyAttendanceUpdated(ChapterAttendance $attendance): void
    {
        $this->notificationService->send(
            $attendance->user_id,
            'chapter_attendance_updated',
            [
                'meeting_date' => $attendance->meeting->meeting_date,
                'status' => $attendance->status
            ]
        );
    }

    /**
     * Notify LOA requested
     */
    protected function notifyLeaveOfAbsenceRequested(ChapterLeaveOfAbsence $loa): void
    {
        $this->notificationService->send(
            $loa->chapter->leadership->user_id,
            'chapter_loa_requested',
            [
                'member_name' => $loa->user->name,
                'start_date' => $loa->start_date,
                'end_date' => $loa->end_date,
                'reason' => $loa->reason
            ]
        );
    }

    /**
     * Notify LOA processed
     */
    protected function notifyLeaveOfAbsenceProcessed(ChapterLeaveOfAbsence $loa): void
    {
        $this->notificationService->send(
            $loa->user_id,
            'chapter_loa_processed',
            [
                'status' => $loa->status,
                'notes' => $loa->notes
            ]
        );
    }
} 