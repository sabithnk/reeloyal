<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class UserTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'task_id',
        'progress',
        'is_completed',
        'completed_at'
    ];

    protected $casts = [
        'progress' => 'integer',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the user that owns the task progress.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the task associated with this progress.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Check if the task is completed.
     */
    public function isCompleted(): bool
    {
        return $this->is_completed;
    }

    /**
     * Check if the task is in progress.
     */
    public function isInProgress(): bool
    {
        return !$this->is_completed && $this->progress > 0;
    }

    /**
     * Update the progress of the task.
     */
    public function updateProgress(int $progress): void
    {
        $this->progress = $progress;
        
        if ($progress >= $this->task->target_value && !$this->is_completed) {
            $this->is_completed = true;
            $this->completed_at = now();
            
            // Award points to user
            $this->user->addPoints($this->task->points, 'task', $this->task_id, "Completed task: {$this->task->name}");
        }
        
        $this->save();
    }

    /**
     * Reset the progress of the task.
     */
    public function resetProgress(): bool
    {
        $this->progress = 0;
        $this->is_completed = false;
        $this->completed_at = null;

        return $this->save();
    }
} 