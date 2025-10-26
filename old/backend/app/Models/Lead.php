<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'assigned_to_user_id',
        'related_reeloyal_user_id',
        'referred_by_user_id',
        'workflow_id',
        'name',
        'email',
        'phone',
        'company_name',
        'source',
        'status',
        'converted_date',
        'closed_lost_date',
        'reason_for_loss_id',
        'notes',
        'custom_fields',
        'last_activity_at',
    ];

    protected $casts = [
        'converted_date' => 'datetime',
        'closed_lost_date' => 'datetime',
        'last_activity_at' => 'datetime',
        'custom_fields' => 'array',
    ];

    // Status constants
    const STATUS_NEW = 'new';
    const STATUS_CONTACTED = 'contacted';
    const STATUS_QUALIFIED = 'qualified';
    const STATUS_PROPOSAL = 'proposal';
    const STATUS_NEGOTIATION = 'negotiation';
    const STATUS_CONVERTED = 'converted';
    const STATUS_CLOSED_LOST = 'closed_lost';
    const STATUS_ARCHIVED = 'archived';

    // Source constants
    const SOURCE_MANUAL = 'manual';
    const SOURCE_REFERRAL = 'referral';
    const SOURCE_MARKETPLACE = 'marketplace';
    const SOURCE_DIGITAL_PRESENCE = 'digital_presence';

    /**
     * Get the business that owns the lead
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the user assigned to the lead
     */
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Get the related Reeloyal user
     */
    public function reeloyalUser()
    {
        return $this->belongsTo(User::class, 'related_reeloyal_user_id');
    }

    /**
     * Get the user who referred this lead
     */
    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    /**
     * Get the workflow assigned to this lead
     */
    public function workflow()
    {
        return $this->belongsTo(CrmWorkflow::class, 'workflow_id');
    }

    /**
     * Get the reason for loss
     */
    public function reasonForLoss()
    {
        return $this->belongsTo(ReasonForLoss::class);
    }

    /**
     * Get all notes for this lead
     */
    public function notes()
    {
        return $this->hasMany(LeadNote::class);
    }

    /**
     * Get all tasks for this lead
     */
    public function tasks()
    {
        return $this->hasMany(LeadTask::class);
    }

    /**
     * Get all interactions for this lead
     */
    public function interactions()
    {
        return $this->hasMany(LeadInteraction::class);
    }

    /**
     * Scope a query to only include leads with a specific status
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include leads from a specific source
     */
    public function scopeWithSource($query, $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Scope a query to only include leads assigned to a specific user
     */
    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to_user_id', $userId);
    }

    /**
     * Scope a query to only include active leads (not archived)
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', self::STATUS_ARCHIVED);
    }

    /**
     * Scope a query to only include archived leads
     */
    public function scopeArchived($query)
    {
        return $query->where('status', self::STATUS_ARCHIVED);
    }

    /**
     * Check if the lead is converted
     */
    public function isConverted(): bool
    {
        return $this->status === self::STATUS_CONVERTED;
    }

    /**
     * Check if the lead is closed-lost
     */
    public function isClosedLost(): bool
    {
        return $this->status === self::STATUS_CLOSED_LOST;
    }

    /**
     * Check if the lead is archived
     */
    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    /**
     * Update the last activity timestamp
     */
    public function updateLastActivity(): void
    {
        $this->update(['last_activity_at' => now()]);
    }

    /**
     * Add a note to the lead
     */
    public function addNote(string $content, int $userId): LeadNote
    {
        return $this->notes()->create([
            'content' => $content,
            'user_id' => $userId
        ]);
    }

    /**
     * Create a task for the lead
     */
    public function createTask(array $data): LeadTask
    {
        return $this->tasks()->create($data);
    }

    /**
     * Log an interaction with the lead
     */
    public function logInteraction(string $type, array $data = []): LeadInteraction
    {
        return $this->interactions()->create([
            'type' => $type,
            'data' => $data
        ]);
    }
} 