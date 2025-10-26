<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FeedbackService
{
    protected $communicationService;

    public function __construct(CommunicationService $communicationService)
    {
        $this->communicationService = $communicationService;
    }

    /**
     * Create a feedback conversation
     */
    public function createFeedbackConversation(User $user, Business $business, array $data): Conversation
    {
        return $this->communicationService->createConversation([
            'type' => Conversation::TYPE_FEEDBACK,
            'title' => 'Feedback from ' . $user->name,
            'description' => $data['description'] ?? null,
            'created_by_user_id' => $user->id,
            'is_mandatory' => false,
            'participants' => $this->getFeedbackParticipants($user, $business),
            'settings' => [
                'category' => $data['category'] ?? 'general',
                'priority' => $data['priority'] ?? 'normal',
                'is_anonymous' => $data['is_anonymous'] ?? false,
                'status' => 'open'
            ]
        ]);
    }

    /**
     * Get feedback participants
     */
    protected function getFeedbackParticipants(User $user, Business $business): array
    {
        $participants = [
            ['user_id' => $user->id, 'role' => 'member']
        ];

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
     * Get user's feedback conversations
     */
    public function getUserFeedback(User $user): Collection
    {
        return $user->conversations()
            ->where('type', Conversation::TYPE_FEEDBACK)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get business feedback conversations
     */
    public function getBusinessFeedback(Business $business, array $filters = []): Collection
    {
        $query = Conversation::where('type', Conversation::TYPE_FEEDBACK)
            ->whereHas('participants', function ($query) use ($business) {
                $query->whereHas('user', function ($q) use ($business) {
                    $q->whereHas('businesses', function ($b) use ($business) {
                        $b->where('businesses.id', $business->id);
                    });
                });
            });

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('settings->status', $filters['status']);
        }

        if (isset($filters['category'])) {
            $query->where('settings->category', $filters['category']);
        }

        if (isset($filters['priority'])) {
            $query->where('settings->priority', $filters['priority']);
        }

        if (isset($filters['is_anonymous'])) {
            $query->where('settings->is_anonymous', $filters['is_anonymous']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Update feedback status
     */
    public function updateFeedbackStatus(Conversation $feedback, string $status): void
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            throw new \Exception('Can only update status for feedback conversations');
        }

        $settings = $feedback->settings ?? [];
        $settings['status'] = $status;

        $feedback->update(['settings' => $settings]);
    }

    /**
     * Update feedback priority
     */
    public function updateFeedbackPriority(Conversation $feedback, string $priority): void
    {
        if ($feedback->type !== Conversation::TYPE_FEEDBACK) {
            throw new \Exception('Can only update priority for feedback conversations');
        }

        $settings = $feedback->settings ?? [];
        $settings['priority'] = $priority;

        $feedback->update(['settings' => $settings]);
    }

    /**
     * Get feedback statistics
     */
    public function getFeedbackStatistics(Business $business): array
    {
        $feedback = $this->getBusinessFeedback($business);

        return [
            'total' => $feedback->count(),
            'open' => $feedback->where('settings->status', 'open')->count(),
            'in_progress' => $feedback->where('settings->status', 'in_progress')->count(),
            'resolved' => $feedback->where('settings->status', 'resolved')->count(),
            'closed' => $feedback->where('settings->status', 'closed')->count(),
            'by_category' => $feedback->groupBy('settings->category')
                ->map->count()
                ->toArray(),
            'by_priority' => $feedback->groupBy('settings->priority')
                ->map->count()
                ->toArray(),
            'anonymous_percentage' => $feedback->count() > 0
                ? round(($feedback->where('settings->is_anonymous', true)->count() / $feedback->count()) * 100, 2)
                : 0
        ];
    }

    /**
     * Get feedback categories
     */
    public function getFeedbackCategories(): array
    {
        return [
            'general' => 'General Feedback',
            'bug' => 'Bug Report',
            'feature' => 'Feature Request',
            'improvement' => 'Improvement Suggestion',
            'complaint' => 'Complaint',
            'praise' => 'Praise',
            'other' => 'Other'
        ];
    }

    /**
     * Get feedback priorities
     */
    public function getFeedbackPriorities(): array
    {
        return [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
            'urgent' => 'Urgent'
        ];
    }

    /**
     * Get feedback statuses
     */
    public function getFeedbackStatuses(): array
    {
        return [
            'open' => 'Open',
            'in_progress' => 'In Progress',
            'resolved' => 'Resolved',
            'closed' => 'Closed'
        ];
    }
} 