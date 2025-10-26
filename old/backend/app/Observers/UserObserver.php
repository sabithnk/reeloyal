<?php

namespace App\Observers;

use App\Models\User;
use App\Events\UserVerified;
use App\Events\UserFullyVerified;
use App\Services\GamificationService;
use Illuminate\Support\Facades\Log;

class UserObserver
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Handle the User "created" event.
     */
    public function created(User $user)
    {
        try {
            // Initialize verification tasks for new user
            $this->gamificationService->initializeUserTasks($user);

            Log::info('User tasks initialized', [
                'user_id' => $user->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to initialize user tasks', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user)
    {
        try {
            // Check if user was just verified
            if ($user->isDirty('verified_at') && $user->verified_at) {
                event(new UserVerified($user));
            }

            // Check if user was just fully verified
            if ($user->isDirty('fully_verified_at') && $user->fully_verified_at) {
                event(new UserFullyVerified($user));
            }

            // Check if profile was updated
            if ($user->isDirty(['name', 'email', 'phone', 'address'])) {
                $this->gamificationService->processProfileUpdate($user);
            }

            Log::info('User updated', [
                'user_id' => $user->id,
                'changes' => $user->getDirty()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle user update', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the User "deleted" event.
     */
    public function deleted(User $user)
    {
        try {
            // Clean up user's gamification data
            $user->taskProgress()->delete();
            $user->badges()->delete();
            $user->luckyDrawTickets()->delete();

            Log::info('User gamification data cleaned up', [
                'user_id' => $user->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to clean up user gamification data', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 