<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Chapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChatService
{
    protected $communicationService;

    public function __construct(CommunicationService $communicationService)
    {
        $this->communicationService = $communicationService;
    }

    /**
     * Create a 1-on-1 chat
     */
    public function createOneOnOneChat(User $user1, User $user2): Conversation
    {
        // Check if chat already exists
        $existingChat = $this->findOneOnOneChat($user1, $user2);
        if ($existingChat) {
            return $existingChat;
        }

        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_ONE_ON_ONE,
            'created_by_user_id' => $user1->id,
            'participants' => [
                ['user_id' => $user1->id, 'role' => 'member'],
                ['user_id' => $user2->id, 'role' => 'member']
            ]
        ]);
    }

    /**
     * Find existing 1-on-1 chat
     */
    public function findOneOnOneChat(User $user1, User $user2): ?Conversation
    {
        return Conversation::where('type', Conversation::TYPE_ONE_ON_ONE)
            ->whereHas('participants', function ($query) use ($user1) {
                $query->where('user_id', $user1->id);
            })
            ->whereHas('participants', function ($query) use ($user2) {
                $query->where('user_id', $user2->id);
            })
            ->first();
    }

    /**
     * Create a group chat
     */
    public function createGroupChat(array $data): Conversation
    {
        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_GROUP,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'created_by_user_id' => $data['created_by_user_id'],
            'participants' => $data['participants'],
            'settings' => $data['settings'] ?? []
        ]);
    }

    /**
     * Create a chapter chat
     */
    public function createChapterChat(Chapter $chapter, array $data): Conversation
    {
        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_CHAPTER,
            'title' => $data['title'] ?? $chapter->name . ' Chat',
            'description' => $data['description'] ?? null,
            'chapter_id' => $chapter->id,
            'created_by_user_id' => $data['created_by_user_id'],
            'is_mandatory' => $data['is_mandatory'] ?? false,
            'participants' => $this->getChapterParticipants($chapter),
            'settings' => $data['settings'] ?? []
        ]);
    }

    /**
     * Get chapter participants for chat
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

        // Add chapter leaders as admins
        foreach ($chapter->leaders as $leader) {
            $participants[] = [
                'user_id' => $leader->user_id,
                'role' => 'admin'
            ];
        }

        return $participants;
    }

    /**
     * Add participants to a group chat
     */
    public function addParticipants(Conversation $conversation, array $userIds): void
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            throw new \Exception('Can only add participants to group chats');
        }

        foreach ($userIds as $userId) {
            $conversation->addParticipant($userId, 'member');
        }
    }

    /**
     * Remove participants from a group chat
     */
    public function removeParticipants(Conversation $conversation, array $userIds): void
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            throw new \Exception('Can only remove participants from group chats');
        }

        foreach ($userIds as $userId) {
            $conversation->removeParticipant($userId);
        }
    }

    /**
     * Update group chat settings
     */
    public function updateGroupSettings(Conversation $conversation, array $settings): void
    {
        if ($conversation->type !== Conversation::TYPE_GROUP) {
            throw new \Exception('Can only update settings for group chats');
        }

        $conversation->update([
            'settings' => array_merge($conversation->settings ?? [], $settings)
        ]);
    }

    /**
     * Get user's active chats
     */
    public function getUserActiveChats(User $user): Collection
    {
        return $this->communicationService->getUserConversations($user, [
            'is_active' => true
        ]);
    }

    /**
     * Get user's recent chats
     */
    public function getUserRecentChats(User $user, int $limit = 10): Collection
    {
        return $this->communicationService->getUserConversations($user)
            ->take($limit);
    }

    /**
     * Get chat participants
     */
    public function getChatParticipants(Conversation $conversation): Collection
    {
        return $conversation->participants()
            ->with('user')
            ->get();
    }

    /**
     * Check if user can access chat
     */
    public function canAccessChat(Conversation $conversation, User $user): bool
    {
        return $conversation->hasParticipant($user);
    }

    /**
     * Get chat statistics
     */
    public function getChatStatistics(Conversation $conversation): array
    {
        return $this->communicationService->getConversationStatistics($conversation);
    }
} 