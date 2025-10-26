<?php

namespace App\Services;

use App\Models\Committee;
use App\Models\Member;
use App\Models\Chapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CommitteeService
{
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $committee = Committee::create([
                'chapter_id' => $data['chapter_id'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'status' => $data['status'] ?? 'active',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id()
            ]);

            if (isset($data['members'])) {
                foreach ($data['members'] as $memberData) {
                    $committee->members()->attach($memberData['member_id'], [
                        'role' => $memberData['role'] ?? 'member',
                        'joined_at' => now()
                    ]);
                }
            }

            return $committee;
        });
    }

    public function update(Committee $committee, array $data)
    {
        return DB::transaction(function () use ($committee, $data) {
            $committee->update([
                'name' => $data['name'] ?? $committee->name,
                'description' => $data['description'] ?? $committee->description,
                'type' => $data['type'] ?? $committee->type,
                'status' => $data['status'] ?? $committee->status,
                'start_date' => $data['start_date'] ?? $committee->start_date,
                'end_date' => $data['end_date'] ?? $committee->end_date,
                'updated_by' => auth()->id()
            ]);

            if (isset($data['members'])) {
                $committee->members()->detach();
                foreach ($data['members'] as $memberData) {
                    $committee->members()->attach($memberData['member_id'], [
                        'role' => $memberData['role'] ?? 'member',
                        'joined_at' => now()
                    ]);
                }
            }

            return $committee;
        });
    }

    public function delete(Committee $committee)
    {
        return DB::transaction(function () use ($committee) {
            $committee->members()->detach();
            $committee->delete();
            return true;
        });
    }

    public function addMember(Committee $committee, Member $member, string $role = 'member')
    {
        if ($committee->hasMember($member)) {
            throw new \Exception('Member is already part of this committee.');
        }

        return $committee->members()->attach($member->id, [
            'role' => $role,
            'joined_at' => now()
        ]);
    }

    public function removeMember(Committee $committee, Member $member)
    {
        if (!$committee->hasMember($member)) {
            throw new \Exception('Member is not part of this committee.');
        }

        return $committee->members()->detach($member->id);
    }

    public function updateMemberRole(Committee $committee, Member $member, string $role)
    {
        if (!$committee->hasMember($member)) {
            throw new \Exception('Member is not part of this committee.');
        }

        return $committee->members()->updateExistingPivot($member->id, [
            'role' => $role
        ]);
    }

    public function updateStatus(Committee $committee, string $status)
    {
        if (!in_array($status, ['active', 'inactive', 'pending'])) {
            throw new \Exception('Invalid status.');
        }

        return $committee->update([
            'status' => $status,
            'updated_by' => auth()->id()
        ]);
    }

    public function getActiveCommittees(Chapter $chapter)
    {
        return $chapter->committees()
            ->active()
            ->with(['members', 'creator'])
            ->get();
    }

    public function getInactiveCommittees(Chapter $chapter)
    {
        return $chapter->committees()
            ->inactive()
            ->with(['members', 'creator'])
            ->get();
    }

    public function getPendingCommittees(Chapter $chapter)
    {
        return $chapter->committees()
            ->where('status', 'pending')
            ->with(['members', 'creator'])
            ->get();
    }

    public function getCommitteeStats(Chapter $chapter)
    {
        $stats = [
            'total_committees' => $chapter->committees()->count(),
            'active_committees' => $chapter->committees()->active()->count(),
            'inactive_committees' => $chapter->committees()->inactive()->count(),
            'pending_committees' => $chapter->committees()->where('status', 'pending')->count(),
            'by_type' => [
                'standing' => $chapter->committees()->byType('standing')->count(),
                'ad_hoc' => $chapter->committees()->byType('ad_hoc')->count(),
                'task_force' => $chapter->committees()->byType('task_force')->count()
            ],
            'total_members' => DB::table('committee_members')
                ->join('committees', 'committees.id', '=', 'committee_members.committee_id')
                ->where('committees.chapter_id', $chapter->id)
                ->distinct('member_id')
                ->count('member_id'),
            'by_role' => [
                'leaders' => DB::table('committee_members')
                    ->join('committees', 'committees.id', '=', 'committee_members.committee_id')
                    ->where('committees.chapter_id', $chapter->id)
                    ->where('committee_members.role', 'leader')
                    ->count(),
                'coordinators' => DB::table('committee_members')
                    ->join('committees', 'committees.id', '=', 'committee_members.committee_id')
                    ->where('committees.chapter_id', $chapter->id)
                    ->where('committee_members.role', 'coordinator')
                    ->count(),
                'members' => DB::table('committee_members')
                    ->join('committees', 'committees.id', '=', 'committee_members.committee_id')
                    ->where('committees.chapter_id', $chapter->id)
                    ->where('committee_members.role', 'member')
                    ->count()
            ]
        ];

        return $stats;
    }

    public function searchCommittees(Chapter $chapter, string $query)
    {
        return $chapter->committees()
            ->search($query)
            ->with(['members', 'creator'])
            ->get();
    }

    public function getCommitteeTypes()
    {
        return [
            'standing' => 'Standing Committee',
            'ad_hoc' => 'Ad Hoc Committee',
            'task_force' => 'Task Force'
        ];
    }

    public function getCommitteeStatuses()
    {
        return [
            'active' => 'Active',
            'inactive' => 'Inactive',
            'pending' => 'Pending'
        ];
    }

    public function getMemberRoles()
    {
        return [
            'leader' => 'Leader',
            'coordinator' => 'Coordinator',
            'member' => 'Member'
        ];
    }
} 