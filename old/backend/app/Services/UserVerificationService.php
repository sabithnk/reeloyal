<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerificationTask;
use App\Models\UserTaskProgress;
use App\Models\UserVerificationTask;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;

class UserVerificationService extends BaseService
{
    protected $gamificationService;
    protected $walletOperationService;

    public function __construct(GamificationService $gamificationService)
    {
        parent::__construct(new \App\Models\UserVerificationTask());
        $this->gamificationService = $gamificationService;
        $this->walletOperationService = app(WalletOperationService::class);
    }

    /**
     * Initialize verification tasks for a new user
     */
    public function initializeUserTasks(User $user)
    {
        return $this->gamificationService->initializeUserTasks($user);
    }

    /**
     * Check and update user verification status
     */
    public function checkVerificationStatus(User $user)
    {
        try {
            DB::beginTransaction();

            // Get all basic verification tasks
            $basicTasks = VerificationTask::where('is_basic_verification_task', true)
                ->active()
                ->get();

            // Get user's progress for these tasks
            $progress = UserTaskProgress::where('user_id', $user->id)
                ->whereIn('verification_task_id', $basicTasks->pluck('id'))
                ->get();

            // Check if all basic tasks are completed
            $allBasicTasksCompleted = $progress->every(function ($taskProgress) {
                return $taskProgress->is_completed;
            });

            // Update basic verification status
            if ($allBasicTasksCompleted && !$user->is_basic_verified) {
                $user->is_basic_verified = true;
                $user->save();

                // Dispatch event
                Event::dispatch('user.basic_verified', [$user]);
            }

            // Get all verification tasks
            $allTasks = VerificationTask::active()->get();

            // Get user's progress for all tasks
            $allProgress = UserTaskProgress::where('user_id', $user->id)
                ->whereIn('verification_task_id', $allTasks->pluck('id'))
                ->get();

            // Check if all tasks are completed
            $allTasksCompleted = $allProgress->every(function ($taskProgress) {
                return $taskProgress->is_completed;
            });

            // Update full verification status
            if ($allTasksCompleted && !$user->is_verified) {
                $user->is_verified = true;
                $user->save();

                // Dispatch event
                Event::dispatch('user.verified', [$user]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to check verification status', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's verification progress
     */
    public function getUserVerificationProgress(User $user)
    {
        try {
            $tasks = VerificationTask::active()->get();
            $progress = [];

            foreach ($tasks as $task) {
                $taskProgress = UserTaskProgress::where('user_id', $user->id)
                    ->where('verification_task_id', $task->id)
                    ->first();

                $progress[] = [
                    'task' => [
                        'id' => $task->id,
                        'name' => $task->name,
                        'description' => $task->description,
                        'type' => $task->type,
                        'point_reward' => $task->point_reward
                    ],
                    'progress' => [
                        'current' => $taskProgress ? $taskProgress->progress_current : 0,
                        'target' => $taskProgress ? $taskProgress->progress_target : $task->getProgressTarget(),
                        'percentage' => $taskProgress ? $taskProgress->getProgressPercentage() : 0,
                        'is_completed' => $taskProgress ? $taskProgress->is_completed : false,
                        'points_awarded' => $taskProgress ? $taskProgress->points_awarded : false
                    ]
                ];
            }

            return [
                'is_basic_verified' => $user->is_basic_verified,
                'is_fully_verified' => $user->is_verified,
                'tasks' => $progress
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get user verification progress', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process a new friend invitation
     */
    public function processFriendInvitation(User $user, User $invitedFriend)
    {
        return $this->gamificationService->processFriendInvitation($user, $invitedFriend);
    }

    /**
     * Process a business visit
     */
    public function processBusinessVisit(User $user, Business $business, $transactionAmount)
    {
        return $this->gamificationService->processBusinessVisit($user, $business, $transactionAmount);
    }

    /**
     * Process profile completion
     */
    public function processProfileUpdate(User $user)
    {
        return $this->gamificationService->processProfileUpdate($user);
    }

    /**
     * Award points for completed tasks
     */
    public function awardTaskPoints(UserTaskProgress $progress)
    {
        return $this->gamificationService->awardTaskPoints($progress);
    }

    /**
     * Get verification task configuration
     */
    public function getTaskConfiguration()
    {
        try {
            $tasks = VerificationTask::active()->get();
            $config = [];

            foreach ($tasks as $task) {
                $config[] = [
                    'id' => $task->id,
                    'name' => $task->name,
                    'description' => $task->description,
                    'type' => $task->type,
                    'criteria' => $task->criteria,
                    'point_reward' => $task->point_reward,
                    'wallet_type' => $task->wallet_type,
                    'is_basic_verification_task' => $task->is_basic_verification_task,
                    'order' => $task->order
                ];
            }

            return $config;
        } catch (\Exception $e) {
            Log::error('Failed to get task configuration', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update verification task configuration
     */
    public function updateTaskConfiguration($taskId, $data)
    {
        try {
            DB::beginTransaction();

            $task = VerificationTask::findOrFail($taskId);
            $task->update($data);

            DB::commit();
            return $task;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update task configuration', [
                'task_id' => $taskId,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create new verification task
     */
    public function createTask($data)
    {
        try {
            DB::beginTransaction();

            $task = VerificationTask::create($data);

            DB::commit();
            return $task;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create task', [
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Deactivate verification task
     */
    public function deactivateTask($taskId)
    {
        try {
            DB::beginTransaction();

            $task = VerificationTask::findOrFail($taskId);
            $task->is_active = false;
            $task->save();

            DB::commit();
            return $task;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to deactivate task', [
                'task_id' => $taskId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Complete a verification task for a user
     *
     * @param User $user
     * @param VerificationTask $task
     * @param array $metadata
     * @return UserVerificationTask
     * @throws \Exception
     */
    public function completeTask(User $user, VerificationTask $task, array $metadata = []): UserVerificationTask
    {
        try {
            DB::beginTransaction();

            // Check if task is already completed
            $existingTask = UserVerificationTask::where('user_id', $user->id)
                ->where('verification_task_id', $task->id)
                ->first();

            if ($existingTask) {
                throw new \Exception('Task already completed');
            }

            // Create user verification task record
            $userTask = UserVerificationTask::create([
                'user_id' => $user->id,
                'verification_task_id' => $task->id,
                'status' => 'completed',
                'completed_at' => now(),
                'metadata' => $metadata,
                'created_by' => auth()->id()
            ]);

            // Award points if configured
            if ($task->points_reward > 0) {
                // Get the target wallet type from task configuration
                $walletType = $task->wallet_type ?? 'universal';
                
                // Get user's wallet of the specified type
                $wallet = Wallet::where('user_id', $user->id)
                    ->where('type', $walletType)
                    ->first();

                if (!$wallet) {
                    throw new \Exception("User does not have a {$walletType} wallet");
                }

                // Credit points to wallet
                $this->walletOperationService->credit(
                    $user->id,
                    $wallet->id,
                    $task->points_reward,
                    'verification_task_reward',
                    [
                        'verification_task_id' => $task->id,
                        'task_name' => $task->name,
                        'task_type' => $task->type
                    ]
                );
            }

            DB::commit();
            return $userTask;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to complete verification task', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's completed tasks
     *
     * @param User $user
     * @return array
     */
    public function getCompletedTasks(User $user): array
    {
        return UserVerificationTask::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with(['verificationTask'])
            ->get()
            ->toArray();
    }

    /**
     * Get user's pending tasks
     *
     * @param User $user
     * @return array
     */
    public function getPendingTasks(User $user): array
    {
        $completedTaskIds = UserVerificationTask::where('user_id', $user->id)
            ->where('status', 'completed')
            ->pluck('verification_task_id')
            ->toArray();

        return VerificationTask::whereNotIn('id', $completedTaskIds)
            ->where('is_active', true)
            ->get()
            ->toArray();
    }

    /**
     * Check if user has completed a specific task
     *
     * @param User $user
     * @param VerificationTask $task
     * @return bool
     */
    public function hasCompletedTask(User $user, VerificationTask $task): bool
    {
        return UserVerificationTask::where('user_id', $user->id)
            ->where('verification_task_id', $task->id)
            ->where('status', 'completed')
            ->exists();
    }

    /**
     * Get user's verification progress
     *
     * @param User $user
     * @return array
     */
    public function getVerificationProgress(User $user): array
    {
        $totalTasks = VerificationTask::where('is_active', true)->count();
        $completedTasks = UserVerificationTask::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        return [
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'progress_percentage' => $totalTasks > 0 ? ($completedTasks / $totalTasks) * 100 : 0
        ];
    }

    /**
     * Manually complete a task (admin only)
     *
     * @param User $user
     * @param VerificationTask $task
     * @param string $justification
     * @param array $metadata
     * @return UserVerificationTask
     * @throws \Exception
     */
    public function manuallyCompleteTask(
        User $user,
        VerificationTask $task,
        string $justification,
        array $metadata = []
    ): UserVerificationTask {
        try {
            DB::beginTransaction();

            // Add admin justification to metadata
            $metadata['admin_justification'] = $justification;
            $metadata['completed_by_admin'] = true;
            $metadata['admin_id'] = auth()->id();

            // Complete the task
            $userTask = $this->completeTask($user, $task, $metadata);

            // Log the manual completion
            Log::info('Task manually completed by admin', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'admin_id' => auth()->id(),
                'justification' => $justification
            ]);

            DB::commit();
            return $userTask;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to manually complete task', [
                'user_id' => $user->id,
                'task_id' => $task->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 