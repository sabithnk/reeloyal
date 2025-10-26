<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\BusinessMemberApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Collection;

class ChapterMembershipService extends BaseService
{
    protected $notificationService;
    protected $userVerificationService;

    public function __construct(
        NotificationService $notificationService,
        UserVerificationService $userVerificationService
    ) {
        $this->notificationService = $notificationService;
        $this->userVerificationService = $userVerificationService;
    }

    /**
     * Add a member to a chapter
     */
    public function addMember(int $chapterId, int $userId, array $data = []): ChapterMember
    {
        try {
            DB::beginTransaction();

            // Validate user is a Business Member
            if (!$this->userVerificationService->isBusinessMember($userId)) {
                throw new \Exception('User is not a Business Member');
            }

            // Check if user is already a member of another primary chapter
            $existingMembership = ChapterMember::where('user_id', $userId)
                ->where('is_primary', true)
                ->where('status', 'active')
                ->first();

            if ($existingMembership) {
                throw new \Exception('User is already a member of another primary chapter');
            }

            // Create membership
            $member = ChapterMember::create([
                'chapter_id' => $chapterId,
                'user_id' => $userId,
                'role' => $data['role'] ?? 'member',
                'status' => 'active',
                'is_primary' => $data['is_primary'] ?? true,
                'join_date' => now(),
                'created_by' => auth()->id()
            ]);

            // Notify user
            $this->notifyMembershipAdded($member);

            DB::commit();
            return $member;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add member: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update member status
     */
    public function updateMemberStatus(ChapterMember $member, string $status, ?string $reason = null): bool
    {
        try {
            DB::beginTransaction();

            $oldStatus = $member->status;
            $member->update([
                'status' => $status,
                'status_reason' => $reason,
                'status_changed_at' => now(),
                'status_changed_by' => auth()->id()
            ]);

            // Notify user of status change
            $this->notifyStatusChanged($member, $oldStatus);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update member status: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove member from chapter
     */
    public function removeMember(ChapterMember $member, ?string $reason = null): bool
    {
        try {
            DB::beginTransaction();

            // Archive membership instead of deleting
            $member->update([
                'status' => 'terminated',
                'status_reason' => $reason,
                'terminated_at' => now(),
                'terminated_by' => auth()->id()
            ]);

            // Notify user
            $this->notifyMembershipTerminated($member);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to remove member: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Process Business Member application
     */
    public function processApplication(int $applicationId, string $action, ?string $notes = null): bool
    {
        try {
            DB::beginTransaction();

            $application = BusinessMemberApplication::findOrFail($applicationId);

            if ($action === 'approve') {
                // Add member to chapter
                $member = $this->addMember(
                    $application->chapter_id,
                    $application->user_id,
                    ['role' => 'member']
                );

                // Update application status
                $application->update([
                    'status' => 'approved',
                    'processed_at' => now(),
                    'processed_by' => auth()->id(),
                    'notes' => $notes
                ]);

                // Notify user of approval
                $this->notifyApplicationApproved($application, $member);
            } else {
                // Update application status
                $application->update([
                    'status' => 'rejected',
                    'processed_at' => now(),
                    'processed_by' => auth()->id(),
                    'notes' => $notes
                ]);

                // Notify user of rejection
                $this->notifyApplicationRejected($application);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process application: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get pending applications for a chapter
     */
    public function getPendingApplications(int $chapterId): Collection
    {
        return BusinessMemberApplication::with(['user', 'user.business'])
            ->where('chapter_id', $chapterId)
            ->where('status', 'pending')
            ->get();
    }

    /**
     * Get chapter members with filters
     */
    public function getMembers(int $chapterId, array $filters = []): Collection
    {
        $query = ChapterMember::with(['user', 'user.business'])
            ->where('chapter_id', $chapterId);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['is_primary'])) {
            $query->where('is_primary', $filters['is_primary']);
        }

        return $query->get();
    }

    /**
     * Check if user can join chapter
     */
    public function canJoinChapter(int $userId, int $chapterId): bool
    {
        // Check if user is a Business Member
        if (!$this->userVerificationService->isBusinessMember($userId)) {
            return false;
        }

        // Check if user is already a member
        if (ChapterMember::where('user_id', $userId)
            ->where('chapter_id', $chapterId)
            ->exists()) {
            return false;
        }

        // Check if user is already in another primary chapter
        if (ChapterMember::where('user_id', $userId)
            ->where('is_primary', true)
            ->where('status', 'active')
            ->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Notify user of membership addition
     */
    protected function notifyMembershipAdded(ChapterMember $member): void
    {
        $this->notificationService->send(
            $member->user_id,
            'chapter_membership_added',
            [
                'chapter_name' => $member->chapter->name,
                'role' => $member->role,
                'join_date' => $member->join_date
            ]
        );
    }

    /**
     * Notify user of status change
     */
    protected function notifyStatusChanged(ChapterMember $member, string $oldStatus): void
    {
        $this->notificationService->send(
            $member->user_id,
            'chapter_membership_status_changed',
            [
                'chapter_name' => $member->chapter->name,
                'old_status' => $oldStatus,
                'new_status' => $member->status,
                'reason' => $member->status_reason
            ]
        );
    }

    /**
     * Notify user of membership termination
     */
    protected function notifyMembershipTerminated(ChapterMember $member): void
    {
        $this->notificationService->send(
            $member->user_id,
            'chapter_membership_terminated',
            [
                'chapter_name' => $member->chapter->name,
                'reason' => $member->status_reason,
                'terminated_at' => $member->terminated_at
            ]
        );
    }

    /**
     * Notify user of application approval
     */
    protected function notifyApplicationApproved(BusinessMemberApplication $application, ChapterMember $member): void
    {
        $this->notificationService->send(
            $application->user_id,
            'chapter_application_approved',
            [
                'chapter_name' => $application->chapter->name,
                'role' => $member->role,
                'join_date' => $member->join_date
            ]
        );
    }

    /**
     * Notify user of application rejection
     */
    protected function notifyApplicationRejected(BusinessMemberApplication $application): void
    {
        $this->notificationService->send(
            $application->user_id,
            'chapter_application_rejected',
            [
                'chapter_name' => $application->chapter->name,
                'notes' => $application->notes
            ]
        );
    }
} 