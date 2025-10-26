<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadNote extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lead_id',
        'user_id',
        'content',
        'type',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    // Note type constants
    const TYPE_GENERAL = 'general';
    const TYPE_STATUS_CHANGE = 'status_change';
    const TYPE_TASK_COMPLETION = 'task_completion';
    const TYPE_INTERACTION = 'interaction';
    const TYPE_SYSTEM = 'system';

    /**
     * Get the lead that owns the note
     */
    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the user who created the note
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include notes of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include notes created by a specific user
     */
    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Create a status change note
     */
    public static function createStatusChange(
        Lead $lead,
        int $userId,
        string $oldStatus,
        string $newStatus,
        ?string $reason = null
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_STATUS_CHANGE,
            'content' => "Status changed from {$oldStatus} to {$newStatus}" . ($reason ? ": {$reason}" : ""),
            'metadata' => [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $reason
            ]
        ]);
    }

    /**
     * Create a task completion note
     */
    public static function createTaskCompletion(
        Lead $lead,
        int $userId,
        LeadTask $task
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_TASK_COMPLETION,
            'content' => "Completed task: {$task->title}",
            'metadata' => [
                'task_id' => $task->id,
                'task_type' => $task->type,
                'task_title' => $task->title
            ]
        ]);
    }

    /**
     * Create an interaction note
     */
    public static function createInteraction(
        Lead $lead,
        int $userId,
        string $interactionType,
        array $details = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'type' => self::TYPE_INTERACTION,
            'content' => "Interaction: {$interactionType}",
            'metadata' => array_merge(['interaction_type' => $interactionType], $details)
        ]);
    }

    /**
     * Create a system note
     */
    public static function createSystem(
        Lead $lead,
        string $content,
        array $metadata = []
    ): self {
        return self::create([
            'lead_id' => $lead->id,
            'user_id' => 1, // System user ID
            'type' => self::TYPE_SYSTEM,
            'content' => $content,
            'metadata' => $metadata
        ]);
    }

    /**
     * Get the formatted creation time
     */
    public function getFormattedCreatedAt(): string
    {
        return $this->created_at->format('M d, Y h:i A');
    }

    /**
     * Get the user's name who created the note
     */
    public function getCreatorName(): string
    {
        return $this->user->name ?? 'System';
    }

    /**
     * Get the note type label
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            self::TYPE_GENERAL => 'General Note',
            self::TYPE_STATUS_CHANGE => 'Status Change',
            self::TYPE_TASK_COMPLETION => 'Task Completion',
            self::TYPE_INTERACTION => 'Interaction',
            self::TYPE_SYSTEM => 'System Note',
            default => ucfirst($this->type)
        };
    }
} 