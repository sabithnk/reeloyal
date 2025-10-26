<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserResourceProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'resource_id',
        'progress_current',
        'is_completed',
        'last_position',
        'time_spent',
        'completed_at',
        'metadata'
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'progress_current' => 'float',
        'last_position' => 'integer',
        'time_spent' => 'integer',
        'completed_at' => 'datetime',
        'metadata' => 'array'
    ];

    /**
     * Get the user that owns the progress
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the resource that owns the progress
     */
    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    /**
     * Scope a query to only include completed progress
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Scope a query to only include in-progress items
     */
    public function scopeInProgress($query)
    {
        return $query->where('is_completed', false)
            ->where('progress_current', '>', 0);
    }

    /**
     * Scope a query to only include not started items
     */
    public function scopeNotStarted($query)
    {
        return $query->where('is_completed', false)
            ->where('progress_current', 0);
    }

    /**
     * Update progress for a resource
     */
    public function updateProgress(float $progress, int $position, int $timeSpent): bool
    {
        $this->progress_current = $progress;
        $this->last_position = $position;
        $this->time_spent += $timeSpent;

        // Check if resource should be marked as completed
        if (!$this->is_completed && $this->shouldBeCompleted()) {
            $this->markAsCompleted();
        }

        return $this->save();
    }

    /**
     * Mark the resource as completed
     */
    public function markAsCompleted(): bool
    {
        $this->is_completed = true;
        $this->completed_at = now();
        $this->progress_current = 100;

        return $this->save();
    }

    /**
     * Check if resource should be marked as completed
     */
    protected function shouldBeCompleted(): bool
    {
        if ($this->resource->type === Resource::TYPE_VIDEO) {
            $threshold = config('resources.video_completion_threshold', 95);
            return $this->progress_current >= $threshold;
        }

        return $this->progress_current >= 100;
    }

    /**
     * Get the formatted time spent
     */
    public function getFormattedTimeSpent(): string
    {
        $seconds = $this->time_spent;
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * Get the formatted progress percentage
     */
    public function getFormattedProgress(): string
    {
        return number_format($this->progress_current, 1) . '%';
    }
} 