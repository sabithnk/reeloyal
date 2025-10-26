<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\MeetingLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MeetingLogController extends Controller
{
    protected $meetingLogService;

    public function __construct(MeetingLogService $meetingLogService)
    {
        $this->meetingLogService = $meetingLogService;
        $this->middleware('auth:api');
    }

    /**
     * Log a meeting
     */
    public function logMeeting(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contacts' => 'required|array|min:1',
            'contacts.*' => 'required|exists:crm_contacts,id',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'date' => 'nullable|date',
            'duration' => 'nullable|integer|min:1',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'attendees' => 'nullable|array',
            'attendees.*' => 'nullable|exists:users,id',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'follow_up_required' => 'nullable|boolean',
            'follow_up_date' => 'nullable|date|after:date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->meetingLogService->logMeeting(
            $request->all(),
            $request->user()->id
        );

        if (!$result['success']) {
            return response()->json(['error' => $result['error']], 400);
        }

        return response()->json($result);
    }

    /**
     * Get meeting history for a contact
     */
    public function getContactMeetingHistory(Request $request, int $contactId)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $history = $this->meetingLogService->getContactMeetingHistory(
            $request->user()->id,
            $contactId,
            $request->all()
        );

        return response()->json($history);
    }

    /**
     * Get user's meeting history
     */
    public function getUserMeetingHistory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $history = $this->meetingLogService->getUserMeetingHistory(
            $request->user()->id,
            $request->all()
        );

        return response()->json($history);
    }
} 