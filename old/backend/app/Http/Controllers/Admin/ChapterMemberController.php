<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ChapterRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ChapterMemberController extends Controller
{
    public function index(Chapter $chapter)
    {
        $members = $chapter->members()
            ->with(['user', 'role'])
            ->latest()
            ->paginate(20);

        $roles = ChapterRole::all();
        $stats = [
            'total_members' => $members->total(),
            'active_members' => $chapter->members()->where('status', 'active')->count(),
            'leadership_count' => $chapter->members()
                ->whereHas('role', function ($query) {
                    $query->where('is_leadership', true);
                })
                ->where('status', 'active')
                ->count()
        ];

        return view('admin.chapters.members.index', compact('chapter', 'members', 'roles', 'stats'));
    }

    public function store(Request $request, Chapter $chapter)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('chapter_members')->where(function ($query) use ($chapter) {
                    return $query->where('chapter_id', $chapter->id);
                })
            ],
            'role_id' => 'required|exists:chapter_roles,id',
            'status' => 'required|string|in:active,inactive,suspended,on_leave'
        ]);

        DB::beginTransaction();
        try {
            $member = $chapter->members()->create($validated);

            // Notify the user
            $member->user->notify(new ChapterMembershipNotification($chapter, $member));

            DB::commit();
            return back()->with('success', 'Member added successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to add member: ' . $e->getMessage());
        }
    }

    public function update(Request $request, Chapter $chapter, ChapterMember $member)
    {
        $validated = $request->validate([
            'role_id' => 'required|exists:chapter_roles,id',
            'status' => 'required|string|in:active,inactive,suspended,on_leave'
        ]);

        $oldStatus = $member->status;
        $member->update($validated);

        // Notify user of status change
        if ($oldStatus !== $member->status) {
            $member->user->notify(new ChapterMembershipStatusChangedNotification($chapter, $member));
        }

        return back()->with('success', 'Member updated successfully.');
    }

    public function destroy(Chapter $chapter, ChapterMember $member)
    {
        if ($member->isLeadership()) {
            return back()->with('error', 'Cannot remove chapter leadership. Please reassign their role first.');
        }

        $member->delete();
        return back()->with('success', 'Member removed successfully.');
    }

    public function leaveRequest(Request $request, Chapter $chapter, ChapterMember $member)
    {
        $validated = $request->validate([
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after:start_date',
            'reason' => 'required|string|max:1000'
        ]);

        $leaveRequest = $member->leaveRequests()->create($validated);

        // Notify chapter leadership
        $chapter->members()
            ->leadership()
            ->each(function ($leader) use ($leaveRequest) {
                $leader->user->notify(new LeaveRequestNotification($leaveRequest));
            });

        return back()->with('success', 'Leave request submitted successfully.');
    }

    public function approveLeaveRequest(Chapter $chapter, ChapterMember $member, $requestId)
    {
        $leaveRequest = $member->leaveRequests()->findOrFail($requestId);
        
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'This leave request has already been processed.');
        }

        DB::beginTransaction();
        try {
            $leaveRequest->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now()
            ]);

            $member->update(['status' => 'on_leave']);

            // Notify the member
            $member->user->notify(new LeaveRequestApprovedNotification($leaveRequest));

            DB::commit();
            return back()->with('success', 'Leave request approved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to approve leave request: ' . $e->getMessage());
        }
    }

    public function rejectLeaveRequest(Chapter $chapter, ChapterMember $member, $requestId)
    {
        $leaveRequest = $member->leaveRequests()->findOrFail($requestId);
        
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'This leave request has already been processed.');
        }

        $validated = request()->validate([
            'rejection_reason' => 'required|string|max:1000'
        ]);

        $leaveRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason']
        ]);

        // Notify the member
        $member->user->notify(new LeaveRequestRejectedNotification($leaveRequest));

        return back()->with('success', 'Leave request rejected successfully.');
    }

    public function attendance(Chapter $chapter, ChapterMember $member)
    {
        $attendance = $member->attendances()
            ->with('event')
            ->latest()
            ->paginate(20);

        $stats = [
            'attendance_percentage' => $member->getAttendancePercentage(),
            'total_meetings' => $member->attendances()->count(),
            'present_count' => $member->attendances()->where('status', 'present')->count(),
            'absent_count' => $member->attendances()->where('status', 'absent')->count(),
            'substitute_count' => $member->attendances()->where('status', 'substitute')->count()
        ];

        return view('admin.chapters.members.attendance', compact('chapter', 'member', 'attendance', 'stats'));
    }

    public function networking(Chapter $chapter, ChapterMember $member)
    {
        $activities = $member->networkingActivities()
            ->with(['event', 'relatedUser'])
            ->latest()
            ->paginate(20);

        $stats = $member->getNetworkingStats();

        return view('admin.chapters.members.networking', compact('chapter', 'member', 'activities', 'stats'));
    }
} 