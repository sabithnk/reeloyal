<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadTask extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lead_id',
        'assigned_to_user_id',
        'type',
        'title',
        'description',
        'due_date',
        'due_time',
        'is_completed',
        'completed_at',
        'completed_by_user_id',
        'priority',
        'reminder_settings',
    ];

    protected $casts = [
        'due_date' => 'date',
        'due_time' => 'datetime',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'reminder_settings' => 'array',
    ];

    // Task type constants
    const TYPE_CALL = 'call';
    const TYPE_EMAIL = 'email';
    const TYPE_MEETING = 'meeting';
    const TYPE_PROPOSAL = 'proposal';
    const TYPE_FOLLOW_UP = 'follow_up';
    const TYPE_OTHER = 'other';

    // Priority constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    /**
     * Get the lead that owns the task
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the user assigned to the task
     */
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Get the user who completed the task
     */
    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    /**
     * Scope a query to only include tasks of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include tasks with a specific priority
     */
    public function scopeWithPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope a query to only include completed tasks
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Scope a query to only include incomplete tasks
     */
    public function scopeIncomplete($query)
    {
        return $query->where('is_completed', false);
    }

    /**
     * Scope a query to only include overdue tasks
     */
    public function scopeOverdue($query)
    {
        return $query->where('is_completed', false)
            ->where(function ($q) {
                $q->whereDate('due_date', '<', now())
                    ->orWhere(function ($q) {
                        $q->whereDate('due_date', now())
                            ->whereTime('due_time', '<', now());
                    });
            });
    }

    /**
     * Scope a query to only include upcoming tasks
     */
    public function scopeUpcoming($query)
    {
        return $query->where('is_completed', false)
            ->where(function ($q) {
                $q->whereDate('due_date', '>', now())
                    ->orWhere(function ($q) {
                        $q->whereDate('due_date', now())
                            ->whereTime('due_time', '>', now());
                    });
            });
    }

    /**
     * Check if the task is overdue
     */
    public function isOverdue(): bool
    {
        if ($this->is_completed) {
            return false;
        }

        $dueDateTime = $this->due_date->setTimeFromTimeString($this->due_time);
        return $dueDateTime->isPast();
    }

    /**
     * Check if the task is due today
     */
    public function isDueToday(): bool
    {
        return $this->due_date->isToday();
    }

    /**
     * Mark the task as completed
     */
    public function markAsCompleted(int $userId): void
    {
        $this->update([
            'is_completed' => true,
            'completed_at' => now(),
            'completed_by_user_id' => $userId
        ]);
    }

    /**
     * Mark the task as incomplete
     */
    public function markAsIncomplete(): void
    {
        $this->update([
            'is_completed' => false,
            'completed_at' => null,
            'completed_by_user_id' => null
        ]);
    }

    /**
     * Get the due date and time as a Carbon instance
     */
    public function getDueDateTime()
    {
        return $this->due_date->setTimeFromTimeString($this->due_time);
    }

    /**
     * Get the time until the task is due
     */
    public function getTimeUntilDue()
    {
        return now()->diffForHumans($this->getDueDateTime(), [
            'parts' => 2,
            'syntax' => true
        ]);
    }

    /**
     * Get the task's reminder times
     */
    public function getReminderTimes(): array
    {
        $dueDateTime = $this->getDueDateTime();
        $reminders = [];

        foreach ($this->reminder_settings as $setting) {
            $reminders[] = $dueDateTime->copy()->subMinutes($setting);
        }

        return $reminders;
    }
} 