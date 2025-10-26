<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTaskProgress extends Model
{
    protected $table = 'user_task_progress';

    protected $fillable = [
        'user_id',
        'verification_task_id',
        'progress_current',
        'progress_target',
        'is_completed',
        'completed_at',
        'points_awarded',
        'points_awarded_at',
        'metadata'
    ];

    protected $casts = [
        'progress_current' => 'integer',
        'progress_target' => 'integer',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'points_awarded' => 'boolean',
        'points_awarded_at' => 'datetime',
        'metadata' => 'array'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function task()
    {
        return $this->belongsTo(VerificationTask::class, 'verification_task_id');
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    public function scopePending($query)
    {
        return $query->where('is_completed', false);
    }

    public function scopePointsAwarded($query)
    {
        return $query->where('points_awarded', true);
    }

    public function scopePointsPending($query)
    {
        return $query->where('points_awarded', false);
    }

    // Methods
    public function incrementProgress($amount = 1)
    {
        $this->progress_current += $amount;
        
        if ($this->progress_current >= $this->progress_target) {
            $this->complete();
        }
        
        $this->save();
    }

    public function complete()
    {
        if (!$this->is_completed) {
            $this->is_completed = true;
            $this->completed_at = now();
            $this->save();
        }
    }

    public function awardPoints()
    {
        if (!$this->points_awarded && $this->is_completed) {
            $this->points_awarded = true;
            $this->points_awarded_at = now();
            $this->save();
        }
    }

    public function getProgressPercentage()
    {
        return min(100, ($this->progress_current / $this->progress_target) * 100);
    }
} 