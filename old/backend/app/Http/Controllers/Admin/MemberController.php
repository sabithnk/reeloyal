<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Committee;
use App\Models\Event;
use App\Models\Contribution;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class MemberController extends Controller
{
    public function index()
    {
        return view('admin.members.index');
    }

    public function getMembers(Request $request)
    {
        $query = Member::query();

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('membership_type')) {
            $query->where('membership_type', $request->membership_type);
        }

        if ($request->filled('is_verified')) {
            $query->where('is_verified', $request->is_verified);
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Apply sorting
        $sortField = $request->input('sort_field', 'created_at');
        $sortDirection = $request->input('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $members = $query->paginate(10);

        return response()->json($members);
    }

    public function create()
    {
        return view('admin.members.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:members',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'occupation' => 'nullable|string|max:255',
            'employer' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|max:2048',
            'bio' => 'nullable|string',
            'status' => 'required|in:active,inactive,pending',
            'membership_type' => 'required|in:regular,premium,lifetime',
            'membership_start_date' => 'required|date',
            'membership_end_date' => 'nullable|date|after:membership_start_date',
            'password' => 'required|string|min:8',
        ]);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            $path = $request->file('profile_photo')->store('profile-photos', 'public');
            $validated['profile_photo'] = $path;
        }

        // Hash password
        $validated['password'] = Hash::make($validated['password']);

        // Create member
        $member = Member::create($validated);

        // Log activity
        ActivityLog::create([
            'causer_type' => Member::class,
            'causer_id' => auth()->id(),
            'subject_type' => Member::class,
            'subject_id' => $member->id,
            'description' => 'Created new member',
            'properties' => [
                'member_name' => $member->full_name,
                'email' => $member->email,
            ],
        ]);

        return response()->json([
            'message' => 'Member created successfully',
            'member' => $member,
        ]);
    }

    public function show(Member $member)
    {
        $member->load(['committees', 'events', 'contributions']);
        return view('admin.members.show', compact('member'));
    }

    public function edit(Member $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('members')->ignore($member->id)],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'occupation' => 'nullable|string|max:255',
            'employer' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|max:2048',
            'bio' => 'nullable|string',
            'status' => 'required|in:active,inactive,pending',
            'membership_type' => 'required|in:regular,premium,lifetime',
            'membership_start_date' => 'required|date',
            'membership_end_date' => 'nullable|date|after:membership_start_date',
            'password' => 'nullable|string|min:8',
        ]);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            // Delete old photo if exists
            if ($member->profile_photo) {
                Storage::disk('public')->delete($member->profile_photo);
            }
            $path = $request->file('profile_photo')->store('profile-photos', 'public');
            $validated['profile_photo'] = $path;
        }

        // Hash password if provided
        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Update member
        $member->update($validated);

        // Log activity
        ActivityLog::create([
            'causer_type' => Member::class,
            'causer_id' => auth()->id(),
            'subject_type' => Member::class,
            'subject_id' => $member->id,
            'description' => 'Updated member details',
            'properties' => [
                'member_name' => $member->full_name,
                'email' => $member->email,
            ],
        ]);

        return response()->json([
            'message' => 'Member updated successfully',
            'member' => $member,
        ]);
    }

    public function destroy(Member $member)
    {
        // Delete profile photo if exists
        if ($member->profile_photo) {
            Storage::disk('public')->delete($member->profile_photo);
        }

        // Log activity before deletion
        ActivityLog::create([
            'causer_type' => Member::class,
            'causer_id' => auth()->id(),
            'subject_type' => Member::class,
            'subject_id' => $member->id,
            'description' => 'Deleted member',
            'properties' => [
                'member_name' => $member->full_name,
                'email' => $member->email,
            ],
        ]);

        $member->delete();

        return response()->json([
            'message' => 'Member deleted successfully',
        ]);
    }

    public function verify(Member $member)
    {
        $member->update([
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        // Log activity
        ActivityLog::create([
            'causer_type' => Member::class,
            'causer_id' => auth()->id(),
            'subject_type' => Member::class,
            'subject_id' => $member->id,
            'description' => 'Verified member',
            'properties' => [
                'member_name' => $member->full_name,
                'email' => $member->email,
            ],
        ]);

        return response()->json([
            'message' => 'Member verified successfully',
            'member' => $member,
        ]);
    }

    public function getMemberStats(Member $member)
    {
        $stats = [
            'total_contributions' => $member->total_contributions,
            'contribution_count' => $member->contribution_count,
            'average_contribution' => $member->average_contribution,
            'committee_count' => $member->committees()->count(),
            'event_count' => $member->events()->count(),
            'recent_contributions' => $member->contributions()
                ->latest()
                ->take(5)
                ->get(),
            'upcoming_events' => $member->events()
                ->where('start_date', '>', now())
                ->take(5)
                ->get(),
        ];

        return response()->json($stats);
    }

    public function export()
    {
        $members = Member::all();
        $filename = 'members-' . now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($members) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'ID',
                'Name',
                'Email',
                'Phone',
                'Status',
                'Membership Type',
                'Start Date',
                'End Date',
                'Total Contributions',
                'Contribution Count',
                'Created At',
            ]);

            // Add data
            foreach ($members as $member) {
                fputcsv($file, [
                    $member->id,
                    $member->full_name,
                    $member->email,
                    $member->phone,
                    $member->status,
                    $member->membership_type,
                    $member->membership_start_date,
                    $member->membership_end_date,
                    $member->total_contributions,
                    $member->contribution_count,
                    $member->created_at,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
} 