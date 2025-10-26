<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Task extends Model
{
    protected $fillable = [
        'name',
        'description',
        'points',
        'type',
        'target_value',
        'is_active',
        'start_date',
        'end_date',
        'recurrence',
        'recurrence_data',
    ];

    protected $casts = [
        'points' => 'decimal:2',
        'target_value' => 'array',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'recurrence_data' => 'array',
    ];

    /**
     * Get the user tasks for this task.
     */
    public function userTasks(): HasMany
    {
        return $this->hasMany(UserTask::class);
    }

    /**
     * Check if a user has completed this task.
     */
    public function isCompletedByUser(User $user): bool
    {
        return $this->userTasks()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->exists();
    }

    /**
     * Get the progress of a user for this task.
     */
    public function getUserProgress(User $user): ?UserTask
    {
        return $this->userTasks()
            ->where('user_id', $user->id)
            ->first();
    }

    /**
     * Start the task for a user.
     */
    public function startForUser(User $user): UserTask
    {
        return $this->userTasks()->create([
            'user_id' => $user->id,
            'status' => 'in_progress',
            'progress_data' => [],
        ]);
    }

    /**
     * Update the progress of a user for this task.
     */
    public function updateUserProgress(User $user, array $progressData): ?UserTask
    {
        $userTask = $this->getUserProgress($user);
        
        if (!$userTask) {
            return null;
        }

        $userTask->progress_data = array_merge($userTask->progress_data ?? [], $progressData);
        
        // Check if task is completed based on requirements
        if ($this->checkCompletion($userTask->progress_data)) {
            $userTask->status = 'completed';
            $userTask->completed_at = now();
            
            // Award points if any
            if ($this->points > 0) {
                $user->addPoints($this->points, "Task completion: {$this->name}");
            }
        }
        
        $userTask->save();
        return $userTask;
    }

    /**
     * Check if the task is completed based on progress data.
     */
    protected function checkCompletion(array $progressData): bool
    {
        return $this->calculateProgress($progressData) >= 100;
    }

    public function isCompleted(): bool
    {
        return $this->progress_data['current_value'] >= $this->target_value['value'] ?? 0;
    }

    public function isActive(): bool
    {
        return $this->is_active && now()->between($this->start_date, $this->end_date);
    }

    public function calculateProgress(array $progressData): float
    {
        $targetValue = $this->target_value['value'] ?? 0;
        $currentValue = $progressData['current_value'] ?? 0;
        
        if ($targetValue <= 0) {
            return 0;
        }

        return min(100, ($currentValue / $targetValue) * 100);
    }

    public function getCompletionsCountAttribute(): int
    {
        return $this->userTasks()->where('is_completed', true)->count();
    }
} 