<?php

namespace App\Http\Controllers;

use App\Services\NetworkingActivityService;
use App\Models\Chapter;
use App\Models\NetworkingActivity;
use App\Models\NetworkingDispute;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class NetworkingActivityController extends Controller
{
    protected $activityService;

    public function __construct(NetworkingActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    /**
     * Log networking referral
     */
    public function logReferral(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'referral_name' => 'required|string',
            'referral_business' => 'required|string',
            'referral_contact' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $activity = $this->activityService->logReferral(
                auth()->id(),
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'message' => 'Referral logged successfully',
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to log referral',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Log TYFCB (Thank You For Closed Business)
     */
    public function logTYFCB(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'referral_name' => 'required|string',
            'referral_business' => 'required|string',
            'business_value' => 'required|numeric|min:0',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $activity = $this->activityService->logTYFCB(
                auth()->id(),
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'message' => 'TYFCB logged successfully',
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to log TYFCB',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Log 121 meeting
     */
    public function logOneToOne(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'meeting_date' => 'required|date',
            'meeting_location' => 'required|string',
            'meeting_duration' => 'required|integer|min:1',
            'meeting_outcome' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $activity = $this->activityService->logOneToOne(
                auth()->id(),
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'message' => '121 meeting logged successfully',
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to log 121 meeting',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Log visitor brought
     */
    public function logVisitorBrought(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'visitor_name' => 'required|string',
            'visitor_business' => 'required|string',
            'visitor_contact' => 'required|string',
            'meeting_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $activity = $this->activityService->logVisitorBrought(
                auth()->id(),
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'message' => 'Visitor brought logged successfully',
                'data' => $activity
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to log visitor brought',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit activity dispute
     */
    public function submitDispute(Request $request, NetworkingActivity $activity): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $dispute = $this->activityService->submitDispute(
                auth()->id(),
                $activity->id,
                $request->all()
            );

            return response()->json([
                'message' => 'Dispute submitted successfully',
                'data' => $dispute
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to submit dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process activity dispute
     */
    public function processDispute(Request $request, NetworkingDispute $dispute): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'notes' => 'required_if:action,reject|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->activityService->processDispute(
                $dispute,
                $request->action,
                $request->notes
            );

            return response()->json([
                'message' => 'Dispute processed successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get member activity history
     */
    public function getMemberActivityHistory(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $history = $this->activityService->getMemberActivityHistory(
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
                'message' => 'Failed to fetch activity history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export member activity history
     */
    public function exportMemberActivityHistory(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $filename = $this->activityService->exportMemberActivityHistory(
                auth()->id(),
                $chapter->id,
                $request->start_date ? Carbon::parse($request->start_date) : null,
                $request->end_date ? Carbon::parse($request->end_date) : null
            );

            return response()->json([
                'message' => 'Activity history exported successfully',
                'filename' => $filename
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to export activity history',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 