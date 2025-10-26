<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Committee;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MemberController extends Controller
{
    protected $memberService;

    public function __construct(MemberService $memberService)
    {
        $this->memberService = $memberService;
    }

    public function index(Request $request)
    {
        $query = Member::query();

        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        if ($request->has('type')) {
            $query->byType($request->type);
        }

        if ($request->has('search')) {
            $query->search($request->search);
        }

        $members = $query->with(['user', 'chapter', 'committees'])
            ->latest('membership_start_date')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'status' => 'success',
            'data' => $members
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'occupation' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'profile_photo' => 'nullable|image|max:2048',
            'membership_type' => 'required|in:regular,student,honorary,lifetime',
            'membership_start_date' => 'required|date',
            'membership_end_date' => 'nullable|date|after:membership_start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $member = $this->memberService->create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Member created successfully',
            'data' => $member
        ]);
    }

    public function show(Member $member)
    {
        $member->load(['user', 'chapter', 'committees', 'events']);

        return response()->json([
            'status' => 'success',
            'data' => $member
        ]);
    }

    public function update(Request $request, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email,' . $member->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'occupation' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'profile_photo' => 'nullable|image|max:2048',
            'membership_type' => 'required|in:regular,student,honorary,lifetime',
            'membership_start_date' => 'required|date',
            'membership_end_date' => 'nullable|date|after:membership_start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $member = $this->memberService->update($member, $request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Member updated successfully',
            'data' => $member
        ]);
    }

    public function destroy(Member $member)
    {
        $this->memberService->delete($member);

        return response()->json([
            'status' => 'success',
            'message' => 'Member deleted successfully'
        ]);
    }

    public function updateStatus(Request $request, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,inactive,pending,suspended',
            'reason' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $member = $this->memberService->updateMembershipStatus(
                $member,
                $request->status,
                $request->reason
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Member status updated successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function updateType(Request $request, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:regular,student,honorary,lifetime',
            'reason' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $member = $this->memberService->updateMembershipType(
                $member,
                $request->type,
                $request->reason
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Member type updated successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function addToCommittee(Request $request, Member $member, Committee $committee)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $member = $this->memberService->addToCommittee(
                $member,
                $committee,
                $request->role
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Member added to committee successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function removeFromCommittee(Member $member, Committee $committee)
    {
        try {
            $member = $this->memberService->removeFromCommittee($member, $committee);

            return response()->json([
                'status' => 'success',
                'message' => 'Member removed from committee successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function updateCommitteeRole(Request $request, Member $member, Committee $committee)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $member = $this->memberService->updateCommitteeRole(
                $member,
                $committee,
                $request->role
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Committee role updated successfully',
                'data' => $member
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function getActiveMembers(Request $request)
    {
        $members = $this->memberService->getActiveMembers($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $members
        ]);
    }

    public function getInactiveMembers(Request $request)
    {
        $members = $this->memberService->getInactiveMembers($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $members
        ]);
    }

    public function getPendingMembers(Request $request)
    {
        $members = $this->memberService->getPendingMembers($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $members
        ]);
    }

    public function getMemberStats(Request $request)
    {
        $stats = $this->memberService->getMemberStats($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $stats
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $members = $this->memberService->searchMembers(
            $request->user()->chapter,
            $request->query
        );

        return response()->json([
            'status' => 'success',
            'data' => $members
        ]);
    }
} 