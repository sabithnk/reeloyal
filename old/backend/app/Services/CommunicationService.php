<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Chapter;
use App\Models\Business;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommunicationService
{
    protected $chatService;
    protected $announcementService;
    protected $notificationPreferenceService;
    protected $feedbackService;
    protected $messageModerationService;

    public function __construct(
        ChatService $chatService,
        AnnouncementService $announcementService,
        NotificationPreferenceService $notificationPreferenceService,
        FeedbackService $feedbackService,
        MessageModerationService $messageModerationService
    ) {
        $this->chatService = $chatService;
        $this->announcementService = $announcementService;
        $this->notificationPreferenceService = $notificationPreferenceService;
        $this->feedbackService = $feedbackService;
        $this->messageModerationService = $messageModerationService;
    }

    /**
     * Create a new conversation
     */
    public function createConversation(array $data): Conversation
    {
        return DB::transaction(function () use ($data) {
            $conversation = Conversation::create([
                'type' => $data['type'],
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
                'created_by_user_id' => $data['created_by_user_id'],
                'is_mandatory' => $data['is_mandatory'] ?? false,
                'is_active' => true,
                'settings' => $data['settings'] ?? [],
            ]);

            // Add participants
            if (isset($data['participants'])) {
                foreach ($data['participants'] as $participant) {
                    $conversation->addParticipant(
                        $participant['user_id'],
                        $participant['role'] ?? 'member'
                    );
                }
            }

            return $conversation;
        });
    }

    /**
     * Send a message in a conversation
     */
    public function sendMessage(Conversation $conversation, User $user, array $data): Message
    {
        // Check if user is a participant
        if (!$conversation->hasParticipant($user)) {
            throw new \Exception('User is not a participant in this conversation');
        }

        // Check if conversation is active
        if (!$conversation->is_active) {
            throw new \Exception('Conversation is not active');
        }

        // Handle file attachments
        $metadata = $data['metadata'] ?? [];
        if (isset($data['file'])) {
            $metadata = array_merge($metadata, $this->handleFileAttachment($data['file']));
        }

        // Create message
        $message = $conversation->messages()->create([
            'user_id' => $user->id,
            'content' => $data['content'],
            'type' => $data['type'] ?? 'text',
            'metadata' => $metadata,
        ]);

        // Update conversation last message timestamp
        $conversation->update(['last_message_at' => now()]);

        // Process message moderation
        $this->messageModerationService->processMessage($message);

        // Send notifications
        $this->sendMessageNotifications($conversation, $message);

        return $message;
    }

    /**
     * Handle file attachment
     */
    protected function handleFileAttachment($file): array
    {
        $path = $file->store('attachments/' . date('Y/m'), 'public');
        
        return [
            'file_url' => Storage::url($path),
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => $file->getMimeType(),
        ];
    }

    /**
     * Send notifications for new message
     */
    protected function sendMessageNotifications(Conversation $conversation, Message $message): void
    {
        $participants = $conversation->participants()
            ->where('user_id', '!=', $message->user_id)
            ->where('is_muted', false)
            ->get();

        foreach ($participants as $participant) {
            $user = $participant->user;
            $preferences = $this->notificationPreferenceService->getPreferences($user);

            if ($preferences->shouldNotify('new_message')) {
                // Send notification based on user preferences
                // This will be implemented in the notification system
            }
        }
    }

    /**
     * Get user's conversations
     */
    public function getUserConversations(User $user, array $filters = []): Collection
    {
        $query = $user->conversations()
            ->with(['participants.user', 'lastMessage'])
            ->orderBy('last_message_at', 'desc');

        // Apply filters
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', "%{$filters['search']}%")
                    ->orWhere('description', 'like', "%{$filters['search']}%");
            });
        }

        return $query->get();
    }

    /**
     * Get conversation messages
     */
    public function getConversationMessages(Conversation $conversation, array $filters = []): Collection
    {
        $query = $conversation->messages()
            ->with(['user', 'readReceipts'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['search'])) {
            $query->where('content', 'like', "%{$filters['search']}%");
        }

        return $query->get();
    }

    /**
     * Mark messages as read
     */
    public function markMessagesAsRead(Conversation $conversation, User $user): void
    {
        $unreadMessages = $conversation->messages()
            ->whereDoesntHave('readReceipts', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->get();

        foreach ($unreadMessages as $message) {
            $message->markAsRead($user);
        }

        // Update participant's last read timestamp
        $conversation->participants()
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);
    }

    /**
     * Get unread message count for a user
     */
    public function getUnreadMessageCount(User $user): int
    {
        return $user->conversations()
            ->whereHas('messages', function ($query) use ($user) {
                $query->whereDoesntHave('readReceipts', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            })
            ->count();
    }

    /**
     * Delete a conversation
     */
    public function deleteConversation(Conversation $conversation): bool
    {
        return DB::transaction(function () use ($conversation) {
            // Delete all messages
            $conversation->messages()->delete();

            // Delete all participants
            $conversation->participants()->delete();

            // Delete the conversation
            return $conversation->delete();
        });
    }

    /**
     * Get conversation statistics
     */
    public function getConversationStatistics(Conversation $conversation): array
    {
        return [
            'total_messages' => $conversation->messages()->count(),
            'total_participants' => $conversation->participants()->count(),
            'active_participants' => $conversation->participants()
                ->where('last_read_at', '>=', now()->subDays(7))
                ->count(),
            'message_types' => $conversation->messages()
                ->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->pluck('count', 'type')
                ->toArray(),
        ];
    }
} 