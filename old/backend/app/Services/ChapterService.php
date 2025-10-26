<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ChapterLeadership;
use App\Models\ChapterMeeting;
use App\Models\ChapterAnnouncement;
use App\Models\ChapterDocument;
use App\Models\ChapterVideo;
use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Collection;

class ChapterService extends BaseService
{
    protected $userVerificationService;
    protected $notificationService;
    protected $communicationService;

    public function __construct(
        UserVerificationService $userVerificationService,
        NotificationService $notificationService,
        CommunicationService $communicationService
    ) {
        $this->userVerificationService = $userVerificationService;
        $this->notificationService = $notificationService;
        $this->communicationService = $communicationService;
    }

    /**
     * Create a new chapter
     */
    public function create(array $data): Chapter
    {
        try {
            DB::beginTransaction();

            // Validate chapter name uniqueness
            if (Chapter::where('name', $data['name'])->exists()) {
                throw new \Exception('Chapter name already exists');
            }

            // Create chapter
            $chapter = Chapter::create([
                'name' => $data['name'],
                'meeting_day' => $data['meeting_day'],
                'meeting_time' => $data['meeting_time'],
                'timezone' => $data['timezone'],
                'location_address' => $data['location_address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => 'pending_setup',
                'created_by' => auth()->id()
            ]);

            // Assign initial leadership
            if (isset($data['initial_leadership'])) {
                foreach ($data['initial_leadership'] as $roleId => $userId) {
                    $this->assignLeadership($chapter->id, $userId, $roleId);
                }
            }

            // Create default group chat
            $this->communicationService->createGroupChat(
                "Chapter {$chapter->name} Announcements",
                $chapter->id,
                'chapter_announcements',
                true // Mandatory channel
            );

            DB::commit();
            return $chapter;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create chapter: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing chapter
     */
    public function update(\Illuminate\Database\Eloquent\Model $model, array $data): bool
    {
        try {
            DB::beginTransaction();

            // Validate name uniqueness if name is being changed
            if (isset($data['name']) && $data['name'] !== $model->name) {
                if (Chapter::where('name', $data['name'])->exists()) {
                    throw new \Exception('Chapter name already exists');
                }
            }

            $model->update($data);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update chapter: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Archive a chapter
     */
    public function archive(Chapter $chapter): bool
    {
        try {
            DB::beginTransaction();

            $chapter->update([
                'status' => 'archived',
                'archived_at' => now(),
                'archived_by' => auth()->id()
            ]);

            // Notify members
            $this->notifyChapterArchived($chapter);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to archive chapter: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Activate a chapter
     */
    public function activate(Chapter $chapter): bool
    {
        try {
            DB::beginTransaction();

            $chapter->update([
                'status' => 'active',
                'activated_at' => now(),
                'activated_by' => auth()->id()
            ]);

            // Notify members
            $this->notifyChapterActivated($chapter);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to activate chapter: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Assign leadership role to a member
     */
    public function assignLeadership(int $chapterId, int $userId, int $roleId): bool
    {
        try {
            DB::beginTransaction();

            // Validate user is a chapter member
            if (!ChapterMember::where('chapter_id', $chapterId)
                ->where('user_id', $userId)
                ->exists()) {
                throw new \Exception('User is not a chapter member');
            }

            // Get role details
            $role = config('chapters.leadership_roles.' . $roleId);
            if (!$role) {
                throw new \Exception('Invalid leadership role');
            }

            // Calculate term end date
            $termEndDate = now()->add($role['default_term_length'], $role['term_unit']);

            // Create leadership record
            ChapterLeadership::create([
                'chapter_id' => $chapterId,
                'user_id' => $userId,
                'role_id' => $roleId,
                'start_date' => now(),
                'end_date' => $termEndDate,
                'created_by' => auth()->id()
            ]);

            // Notify user
            $this->notifyLeadershipAssigned($chapterId, $userId, $role);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to assign leadership: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a chapter announcement
     */
    public function createAnnouncement(int $chapterId, array $data): ChapterAnnouncement
    {
        try {
            DB::beginTransaction();

            $announcement = ChapterAnnouncement::create([
                'chapter_id' => $chapterId,
                'title' => $data['title'],
                'content' => $data['content'],
                'target_segments' => $data['target_segments'] ?? ['all'],
                'created_by' => auth()->id()
            ]);

            // Send notifications
            $this->notifyAnnouncementCreated($announcement);

            DB::commit();
            return $announcement;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create announcement: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Upload a chapter document
     */
    public function uploadDocument(int $chapterId, array $data): ChapterDocument
    {
        try {
            DB::beginTransaction();

            // Validate file
            $file = $data['file'];
            $maxSize = config('chapters.document_max_size');
            if ($file->getSize() > $maxSize) {
                throw new \Exception('File size exceeds maximum allowed size');
            }

            // Store file
            $path = $file->store('chapters/' . $chapterId . '/documents');

            // Create document record
            $document = ChapterDocument::create([
                'chapter_id' => $chapterId,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'file_path' => $path,
                'file_type' => $file->getClientOriginalExtension(),
                'file_size' => $file->getSize(),
                'created_by' => auth()->id()
            ]);

            DB::commit();
            return $document;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to upload document: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Upload a virtual attendance video
     */
    public function uploadVideo(int $chapterId, array $data): ChapterVideo
    {
        try {
            DB::beginTransaction();

            // Validate file
            $file = $data['file'];
            $maxDuration = config('chapters.video_max_duration');
            
            // TODO: Implement video duration validation
            // This would require a video processing library or service

            // Store file
            $path = $file->store('chapters/' . $chapterId . '/videos');

            // Create video record
            $video = ChapterVideo::create([
                'chapter_id' => $chapterId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'file_path' => $path,
                'duration' => $maxDuration, // TODO: Get actual duration
                'created_by' => auth()->id()
            ]);

            DB::commit();
            return $video;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to upload video: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get chapter roster
     */
    public function getRoster(int $chapterId, array $filters = []): Collection
    {
        $query = ChapterMember::with(['user', 'user.business'])
            ->where('chapter_id', $chapterId);

        // Apply filters
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('business', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['industry'])) {
            $query->whereHas('user.business', function ($q) use ($filters) {
                $q->where('industry', $filters['industry']);
            });
        }

        return $query->get();
    }

    /**
     * Get chapter calendar
     */
    public function getCalendar(int $chapterId, ?string $startDate = null, ?string $endDate = null): Collection
    {
        $query = ChapterMeeting::where('chapter_id', $chapterId);

        if ($startDate) {
            $query->where('meeting_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('meeting_date', '<=', $endDate);
        }

        return $query->orderBy('meeting_date')->get();
    }

    /**
     * Notify chapter members about chapter status change
     */
    protected function notifyChapterArchived(Chapter $chapter): void
    {
        $members = $chapter->members;
        foreach ($members as $member) {
            $this->notificationService->send(
                $member->user_id,
                'chapter_archived',
                [
                    'chapter_name' => $chapter->name,
                    'archived_at' => $chapter->archived_at
                ]
            );
        }
    }

    /**
     * Notify chapter members about chapter activation
     */
    protected function notifyChapterActivated(Chapter $chapter): void
    {
        $members = $chapter->members;
        foreach ($members as $member) {
            $this->notificationService->send(
                $member->user_id,
                'chapter_activated',
                [
                    'chapter_name' => $chapter->name,
                    'activated_at' => $chapter->activated_at
                ]
            );
        }
    }

    /**
     * Notify user about leadership assignment
     */
    protected function notifyLeadershipAssigned(int $chapterId, int $userId, array $role): void
    {
        $this->notificationService->send(
            $userId,
            'leadership_assigned',
            [
                'chapter_id' => $chapterId,
                'role_name' => $role['name'],
                'start_date' => now(),
                'end_date' => now()->add($role['default_term_length'], $role['term_unit'])
            ]
        );
    }

    /**
     * Notify members about new announcement
     */
    protected function notifyAnnouncementCreated(ChapterAnnouncement $announcement): void
    {
        $members = $announcement->chapter->members;
        foreach ($members as $member) {
            // Check if member is in target segment
            if (in_array('all', $announcement->target_segments) ||
                in_array($member->role, $announcement->target_segments)) {
                $this->notificationService->send(
                    $member->user_id,
                    'chapter_announcement',
                    [
                        'chapter_name' => $announcement->chapter->name,
                        'announcement_title' => $announcement->title,
                        'announcement_content' => $announcement->content
                    ]
                );
            }
        }
    }
} 