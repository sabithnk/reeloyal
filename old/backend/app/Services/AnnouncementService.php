<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\Conversation;
use App\Models\Chapter;
use App\Models\Business;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnnouncementService extends BaseService
{
    protected $model = Announcement::class;
    protected $communicationService;

    public function __construct(CommunicationService $communicationService)
    {
        $this->communicationService = $communicationService;
    }

    public function create(array $data)
    {
        $data['uuid'] = (string) Str::uuid();
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return Announcement::create($data);
    }

    public function update(Announcement $announcement, array $data)
    {
        $data['updated_by'] = auth()->id();
        $announcement->update($data);
        return $announcement;
    }

    public function delete(Announcement $announcement)
    {
        return $announcement->delete();
    }

    public function activate(Announcement $announcement)
    {
        $announcement->update([
            'is_active' => true,
            'updated_by' => auth()->id()
        ]);
        return $announcement;
    }

    public function deactivate(Announcement $announcement)
    {
        $announcement->update([
            'is_active' => false,
            'updated_by' => auth()->id()
        ]);
        return $announcement;
    }

    public function getActiveAnnouncements()
    {
        return Announcement::active()
            ->with(['chapter', 'creator'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAnnouncementsByChapter($chapterId)
    {
        return Announcement::byChapter($chapterId)
            ->with(['creator', 'updater'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getPublicAnnouncements()
    {
        return Announcement::public()
            ->active()
            ->with(['chapter', 'creator'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAnnouncementsByType($type)
    {
        return Announcement::byType($type)
            ->with(['chapter', 'creator'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getAnnouncementsByPriority($priority)
    {
        return Announcement::byPriority($priority)
            ->with(['chapter', 'creator'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function searchAnnouncements($query)
    {
        return Announcement::search($query)
            ->with(['chapter', 'creator'])
            ->orderBy('priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Create a business-wide announcement
     */
    public function createBusinessAnnouncement(Business $business, array $data): Conversation
    {
        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_ANNOUNCEMENT,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'created_by_user_id' => $data['created_by_user_id'],
            'is_mandatory' => $data['is_mandatory'] ?? false,
            'participants' => $this->getBusinessParticipants($business),
            'settings' => [
                'is_pinned' => $data['is_pinned'] ?? false,
                'expires_at' => $data['expires_at'] ?? null,
                'target_roles' => $data['target_roles'] ?? null
            ]
        ]);
    }

    /**
     * Create a chapter announcement
     */
    public function createChapterAnnouncement(Chapter $chapter, array $data): Conversation
    {
        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_ANNOUNCEMENT,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'chapter_id' => $chapter->id,
            'created_by_user_id' => $data['created_by_user_id'],
            'is_mandatory' => $data['is_mandatory'] ?? false,
            'participants' => $this->getChapterParticipants($chapter),
            'settings' => [
                'is_pinned' => $data['is_pinned'] ?? false,
                'expires_at' => $data['expires_at'] ?? null,
                'target_roles' => $data['target_roles'] ?? null
            ]
        ]);
    }

    /**
     * Get business participants for announcement
     */
    protected function getBusinessParticipants(Business $business): array
    {
        $participants = [];
        
        // Add business members
        foreach ($business->members as $member) {
            $participants[] = [
                'user_id' => $member->user_id,
                'role' => 'member'
            ];
        }

        // Add business admins
        foreach ($business->admins as $admin) {
            $participants[] = [
                'user_id' => $admin->user_id,
                'role' => 'admin'
            ];
        }

        return $participants;
    }

    /**
     * Get chapter participants for announcement
     */
    protected function getChapterParticipants(Chapter $chapter): array
    {
        $participants = [];
        
        // Add chapter members
        foreach ($chapter->members as $member) {
            $participants[] = [
                'user_id' => $member->user_id,
                'role' => 'member'
            ];
        }

        // Add chapter leaders
        foreach ($chapter->leaders as $leader) {
            $participants[] = [
                'user_id' => $leader->user_id,
                'role' => 'admin'
            ];
        }

        return $participants;
    }

    /**
     * Get active announcements for a user
     */
    public function getUserActiveAnnouncements(User $user): Collection
    {
        return $user->conversations()
            ->where('type', Conversation::TYPE_ANNOUNCEMENT)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('settings->expires_at')
                    ->orWhere('settings->expires_at', '>', now());
            })
            ->orderBy('settings->is_pinned', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get pinned announcements for a user
     */
    public function getUserPinnedAnnouncements(User $user): Collection
    {
        return $user->conversations()
            ->where('type', Conversation::TYPE_ANNOUNCEMENT)
            ->where('is_active', true)
            ->where('settings->is_pinned', true)
            ->where(function ($query) {
                $query->whereNull('settings->expires_at')
                    ->orWhere('settings->expires_at', '>', now());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Pin/Unpin an announcement
     */
    public function togglePinAnnouncement(Conversation $announcement, bool $pin): void
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            throw new \Exception('Can only pin/unpin announcements');
        }

        $settings = $announcement->settings ?? [];
        $settings['is_pinned'] = $pin;

        $announcement->update(['settings' => $settings]);
    }

    /**
     * Set announcement expiration
     */
    public function setAnnouncementExpiration(Conversation $announcement, ?string $expiresAt): void
    {
        if ($announcement->type !== Conversation::TYPE_ANNOUNCEMENT) {
            throw new \Exception('Can only set expiration for announcements');
        }

        $settings = $announcement->settings ?? [];
        $settings['expires_at'] = $expiresAt;

        $announcement->update(['settings' => $settings]);
    }

    /**
     * Get announcement statistics
     */
    public function getAnnouncementStatistics(Conversation $announcement): array
    {
        $stats = $this->communicationService->getConversationStatistics($announcement);
        
        // Add announcement-specific statistics
        $stats['read_count'] = $announcement->messages()
            ->first()
            ->readReceipts()
            ->count();
        
        $stats['total_recipients'] = $announcement->participants()->count();
        $stats['read_percentage'] = $stats['total_recipients'] > 0 
            ? round(($stats['read_count'] / $stats['total_recipients']) * 100, 2)
            : 0;

        return $stats;
    }

    /**
     * Clean up expired announcements
     */
    public function cleanupExpiredAnnouncements(): void
    {
        Conversation::where('type', Conversation::TYPE_ANNOUNCEMENT)
            ->where('is_active', true)
            ->where('settings->expires_at', '<=', now())
            ->update(['is_active' => false]);
    }
} 