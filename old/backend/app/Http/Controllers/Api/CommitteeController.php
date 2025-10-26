<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\Member;
use App\Services\CommitteeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommitteeController extends Controller
{
    protected $committeeService;

    public function __construct(CommitteeService $committeeService)
    {
        $this->committeeService = $committeeService;
    }

    public function index(Request $request)
    {
        $query = $request->user()->chapter->committees();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('search')) {
            $query->search($request->search);
        }

        $committees = $query->with(['members', 'creator'])
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->per_page ?? 10);

        return response()->json([
            'status' => 'success',
            'data' => $committees
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:standing,ad_hoc,task_force',
            'status' => 'nullable|in:active,inactive,pending',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'members' => 'nullable|array',
            'members.*.member_id' => 'required|exists:members,id',
            'members.*.role' => 'required|in:leader,coordinator,member'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->all();
            $data['chapter_id'] = $request->user()->chapter->id;
            $committee = $this->committeeService->create($data);

            return response()->json([
                'status' => 'success',
                'message' => 'Committee created successfully',
                'data' => $committee
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Committee $committee)
    {
        $committee->load(['members', 'creator', 'updater']);
        return response()->json([
            'status' => 'success',
            'data' => $committee
        ]);
    }

    public function update(Request $request, Committee $committee)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'type' => 'nullable|in:standing,ad_hoc,task_force',
            'status' => 'nullable|in:active,inactive,pending',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'members' => 'nullable|array',
            'members.*.member_id' => 'required|exists:members,id',
            'members.*.role' => 'required|in:leader,coordinator,member'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $committee = $this->committeeService->update($committee, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Committee updated successfully',
                'data' => $committee
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Committee $committee)
    {
        try {
            $this->committeeService->delete($committee);

            return response()->json([
                'status' => 'success',
                'message' => 'Committee deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function updateStatus(Request $request, Committee $committee)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,inactive,pending'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $committee = $this->committeeService->updateStatus($committee, $request->status);

            return response()->json([
                'status' => 'success',
                'message' => 'Committee status updated successfully',
                'data' => $committee
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function addMember(Request $request, Committee $committee, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|in:leader,coordinator,member'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $this->committeeService->addMember($committee, $member, $request->role);

            return response()->json([
                'status' => 'success',
                'message' => 'Member added to committee successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function removeMember(Committee $committee, Member $member)
    {
        try {
            $this->committeeService->removeMember($committee, $member);

            return response()->json([
                'status' => 'success',
                'message' => 'Member removed from committee successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function updateMemberRole(Request $request, Committee $committee, Member $member)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|in:leader,coordinator,member'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $this->committeeService->updateMemberRole($committee, $member, $request->role);

            return response()->json([
                'status' => 'success',
                'message' => 'Member role updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getActiveCommittees(Request $request)
    {
        $committees = $this->committeeService->getActiveCommittees($request->user()->chapter);
        return response()->json([
            'status' => 'success',
            'data' => $committees
        ]);
    }

    public function getInactiveCommittees(Request $request)
    {
        $committees = $this->committeeService->getInactiveCommittees($request->user()->chapter);
        return response()->json([
            'status' => 'success',
            'data' => $committees
        ]);
    }

    public function getPendingCommittees(Request $request)
    {
        $committees = $this->committeeService->getPendingCommittees($request->user()->chapter);
        return response()->json([
            'status' => 'success',
            'data' => $committees
        ]);
    }

    public function getCommitteeStats(Request $request)
    {
        $stats = $this->committeeService->getCommitteeStats($request->user()->chapter);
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

        $committees = $this->committeeService->searchCommittees(
            $request->user()->chapter,
            $request->query
        );

        return response()->json([
            'status' => 'success',
            'data' => $committees
        ]);
    }

    public function getCommitteeTypes()
    {
        $types = $this->committeeService->getCommitteeTypes();
        return response()->json([
            'status' => 'success',
            'data' => $types
        ]);
    }

    public function getCommitteeStatuses()
    {
        $statuses = $this->committeeService->getCommitteeStatuses();
        return response()->json([
            'status' => 'success',
            'data' => $statuses
        ]);
    }

    public function getMemberRoles()
    {
        $roles = $this->committeeService->getMemberRoles();
        return response()->json([
            'status' => 'success',
            'data' => $roles
        ]);
    }
} 