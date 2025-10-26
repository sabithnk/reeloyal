<?php

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use App\Models\Chapter;
use App\Models\ChapterMeeting;
use App\Models\ChapterAttendance;
use App\Models\ChapterLeaveOfAbsence;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    protected $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Record member attendance
     */
    public function recordAttendance(Request $request, ChapterMeeting $meeting): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:present,absent,substitute',
            'substitute_id' => 'required_if:status,substitute|exists:users,id',
            'substitute_name' => 'required_if:status,substitute|string',
            'substitute_business' => 'required_if:status,substitute|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $attendance = $this->attendanceService->recordAttendance(
                $meeting->id,
                auth()->id(),
                $request->status,
                $request->only(['substitute_id', 'substitute_name', 'substitute_business'])
            );

            return response()->json([
                'message' => 'Attendance recorded successfully',
                'data' => $attendance
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to record attendance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Record visitor attendance
     */
    public function recordVisitorAttendance(Request $request, ChapterMeeting $meeting): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'business' => 'required|string',
            'email' => 'required|email',
            'phone' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $attendance = $this->attendanceService->recordVisitorAttendance(
                $meeting->id,
                $request->all()
            );

            return response()->json([
                'message' => 'Visitor attendance recorded successfully',
                'data' => $attendance
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to record visitor attendance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update attendance record
     */
    public function updateAttendance(Request $request, ChapterAttendance $attendance): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:present,absent,substitute',
            'substitute_id' => 'required_if:status,substitute|exists:users,id',
            'substitute_name' => 'required_if:status,substitute|string',
            'substitute_business' => 'required_if:status,substitute|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->attendanceService->updateAttendance(
                $attendance,
                $request->all()
            );

            return response()->json([
                'message' => 'Attendance updated successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update attendance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit Leave of Absence request
     */
    public function submitLeaveOfAbsence(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'reason' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $loa = $this->attendanceService->submitLeaveOfAbsence(
                auth()->id(),
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'message' => 'Leave of Absence request submitted successfully',
                'data' => $loa
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to submit Leave of Absence request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process Leave of Absence request
     */
    public function processLeaveOfAbsence(Request $request, ChapterLeaveOfAbsence $loa): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'notes' => 'required_if:action,reject|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->attendanceService->processLeaveOfAbsence(
                $loa,
                $request->action,
                $request->notes
            );

            return response()->json([
                'message' => 'Leave of Absence request processed successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process Leave of Absence request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload virtual attendance video
     */
    public function uploadVirtualAttendanceVideo(Request $request, ChapterAttendance $attendance): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'video' => 'required|file|mimes:mp4,mov,avi|max:102400' // 100MB max
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->attendanceService->uploadVirtualAttendanceVideo(
                $attendance,
                $request->file('video')
            );

            return response()->json([
                'message' => 'Virtual attendance video uploaded successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to upload virtual attendance video',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get member attendance history
     */
    public function getMemberAttendanceHistory(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $history = $this->attendanceService->getMemberAttendanceHistory(
                auth()->id(),
                $chapter->id,
                $request->start_date ? Carbon::parse($request->start_date) : null,
                $request->end_date ? Carbon::parse($request->end_date) : null
            );

            return response()->json([
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch attendance history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get member attendance percentage
     */
    public function getAttendancePercentage(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'months' => 'nullable|integer|min:1|max:12'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $percentage = $this->attendanceService->calculateAttendancePercentage(
                auth()->id(),
                $chapter->id,
                $request->months ?? 6
            );

            return response()->json([
                'percentage' => $percentage
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to calculate attendance percentage',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Find potential substitutes
     */
    public function findPotentialSubstitutes(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'meeting_date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $substitutes = $this->attendanceService->findPotentialSubstitutes(
                $chapter->id,
                Carbon::parse($request->meeting_date)
            );

            return response()->json([
                'data' => $substitutes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to find potential substitutes',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 