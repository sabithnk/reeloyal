<?php

namespace App\Http\Controllers;

use App\Services\ChapterMembershipService;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\BusinessMemberApplication;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ChapterMembershipController extends Controller
{
    protected $membershipService;

    public function __construct(ChapterMembershipService $membershipService)
    {
        $this->membershipService = $membershipService;
    }

    /**
     * Add a member to a chapter
     */
    public function addMember(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:member,visitor',
            'is_primary' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $member = $this->membershipService->addMember(
                $chapter->id,
                $request->user_id,
                $request->all()
            );

            return response()->json([
                'message' => 'Member added successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to add member',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update member status
     */
    public function updateMemberStatus(Request $request, Chapter $chapter, ChapterMember $member): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,suspended,leave_of_absence,lapsed,terminated',
            'reason' => 'required_if:status,suspended,terminated|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->membershipService->updateMemberStatus(
                $member,
                $request->status,
                $request->reason
            );

            return response()->json([
                'message' => 'Member status updated successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update member status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove member from chapter
     */
    public function removeMember(Request $request, Chapter $chapter, ChapterMember $member): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->membershipService->removeMember(
                $member,
                $request->reason
            );

            return response()->json([
                'message' => 'Member removed successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to remove member',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process Business Member application
     */
    public function processApplication(Request $request, BusinessMemberApplication $application): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'notes' => 'required_if:action,reject|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $success = $this->membershipService->processApplication(
                $application->id,
                $request->action,
                $request->notes
            );

            return response()->json([
                'message' => 'Application processed successfully',
                'success' => $success
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process application',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get pending applications
     */
    public function getPendingApplications(Chapter $chapter): JsonResponse
    {
        try {
            $applications = $this->membershipService->getPendingApplications($chapter->id);

            return response()->json([
                'data' => $applications
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch pending applications',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get chapter members
     */
    public function getMembers(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'in:active,suspended,leave_of_absence,lapsed,terminated',
            'role' => 'in:member,visitor',
            'is_primary' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $members = $this->membershipService->getMembers(
                $chapter->id,
                $request->all()
            );

            return response()->json([
                'data' => $members
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch members',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if user can join chapter
     */
    public function canJoinChapter(Request $request, Chapter $chapter): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $canJoin = $this->membershipService->canJoinChapter(
                $request->user_id,
                $chapter->id
            );

            return response()->json([
                'can_join' => $canJoin
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to check join eligibility',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 