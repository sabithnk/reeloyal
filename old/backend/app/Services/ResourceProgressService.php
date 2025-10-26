<?php

namespace App\Services;

use App\Models\Resource;
use App\Models\User;
use App\Models\UserResourceProgress;
use Illuminate\Support\Collection;

class ResourceProgressService
{
    protected $walletOperationService;
    protected $gamificationService;
    protected $notificationService;

    public function __construct(
        WalletOperationService $walletOperationService,
        GamificationService $gamificationService,
        NotificationService $notificationService
    ) {
        $this->walletOperationService = $walletOperationService;
        $this->gamificationService = $gamificationService;
        $this->notificationService = $notificationService;
    }

    /**
     * Get user's progress for all resources
     */
    public function getUserProgress(User $user): Collection
    {
        return UserResourceProgress::with('resource')
            ->where('user_id', $user->id)
            ->get();
    }

    /**
     * Get user's progress for a specific resource
     */
    public function getResourceProgress(User $user, Resource $resource): ?UserResourceProgress
    {
        return UserResourceProgress::where('user_id', $user->id)
            ->where('resource_id', $resource->id)
            ->first();
    }

    /**
     * Update progress for a resource
     */
    public function updateProgress(
        User $user,
        Resource $resource,
        float $progress,
        int $position,
        int $timeSpent
    ): UserResourceProgress {
        $userProgress = UserResourceProgress::firstOrNew([
            'user_id' => $user->id,
            'resource_id' => $resource->id
        ]);

        $userProgress->updateProgress($progress, $position, $timeSpent);

        // Check if resource is completed
        if ($userProgress->is_completed && !$userProgress->wasRecentlyCompleted()) {
            $this->handleResourceCompletion($user, $resource);
        }

        return $userProgress;
    }

    /**
     * Mark a resource as completed
     */
    public function markAsCompleted(User $user, Resource $resource): UserResourceProgress
    {
        $userProgress = UserResourceProgress::firstOrNew([
            'user_id' => $user->id,
            'resource_id' => $resource->id
        ]);

        if (!$userProgress->is_completed) {
            $userProgress->markAsCompleted();
            $this->handleResourceCompletion($user, $resource);
        }

        return $userProgress;
    }

    /**
     * Handle resource completion
     */
    protected function handleResourceCompletion(User $user, Resource $resource): void
    {
        // Award points if configured
        if ($resource->points_reward > 0) {
            $this->walletOperationService->credit(
                $user,
                $resource->points_reward,
                'Resource Completion',
                [
                    'resource_id' => $resource->id,
                    'resource_title' => $resource->title
                ]
            );
        }

        // Process gamification if linked
        $this->gamificationService->processResourceCompletion($user, $resource);

        // Send notification
        $this->notificationService->send(
            $user,
            'Resource Completed',
            "You've completed the resource: {$resource->title}",
            [
                'type' => 'resource_completed',
                'resource_id' => $resource->id,
                'points_awarded' => $resource->points_reward
            ]
        );
    }

    /**
     * Get user's completion statistics
     */
    public function getCompletionStatistics(User $user): array
    {
        $progress = $this->getUserProgress($user);

        return [
            'total_resources' => Resource::count(),
            'completed_resources' => $progress->where('is_completed', true)->count(),
            'in_progress_resources' => $progress->where('is_completed', false)
                ->where('progress_current', '>', 0)
                ->count(),
            'not_started_resources' => $progress->where('is_completed', false)
                ->where('progress_current', 0)
                ->count(),
            'total_time_spent' => $progress->sum('time_spent'),
            'completion_rate' => $progress->count() > 0
                ? ($progress->where('is_completed', true)->count() / $progress->count()) * 100
                : 0
        ];
    }

    /**
     * Get user's progress by resource type
     */
    public function getProgressByType(User $user): array
    {
        $progress = $this->getUserProgress($user);

        return $progress->groupBy('resource.type')
            ->map(function ($items) {
                return [
                    'total' => $items->count(),
                    'completed' => $items->where('is_completed', true)->count(),
                    'in_progress' => $items->where('is_completed', false)
                        ->where('progress_current', '>', 0)
                        ->count(),
                    'not_started' => $items->where('is_completed', false)
                        ->where('progress_current', 0)
                        ->count(),
                    'total_time_spent' => $items->sum('time_spent')
                ];
            })
            ->toArray();
    }

    /**
     * Get user's progress by category
     */
    public function getProgressByCategory(User $user): array
    {
        $progress = $this->getUserProgress($user);

        return $progress->groupBy('resource.category_id')
            ->map(function ($items) {
                return [
                    'total' => $items->count(),
                    'completed' => $items->where('is_completed', true)->count(),
                    'in_progress' => $items->where('is_completed', false)
                        ->where('progress_current', '>', 0)
                        ->count(),
                    'not_started' => $items->where('is_completed', false)
                        ->where('progress_current', 0)
                        ->count(),
                    'total_time_spent' => $items->sum('time_spent')
                ];
            })
            ->toArray();
    }

    /**
     * Reset progress for a resource
     */
    public function resetProgress(User $user, Resource $resource): bool
    {
        return UserResourceProgress::where('user_id', $user->id)
            ->where('resource_id', $resource->id)
            ->delete();
    }

    /**
     * Get recently completed resources
     */
    public function getRecentlyCompleted(User $user, int $limit = 5): Collection
    {
        return UserResourceProgress::with('resource')
            ->where('user_id', $user->id)
            ->where('is_completed', true)
            ->orderBy('completed_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get in-progress resources
     */
    public function getInProgress(User $user, int $limit = 5): Collection
    {
        return UserResourceProgress::with('resource')
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->where('progress_current', '>', 0)
            ->orderBy('updated_at', 'desc')
            ->limit($limit)
            ->get();
    }
} 