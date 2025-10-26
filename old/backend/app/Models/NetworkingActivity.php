<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NetworkingActivity extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'chapter_id',
        'type',
        'status',
        'referral_name',
        'referral_business',
        'referral_contact',
        'business_value',
        'meeting_date',
        'meeting_location',
        'meeting_duration',
        'meeting_outcome',
        'visitor_name',
        'visitor_business',
        'visitor_contact',
        'notes',
        'dispute_notes',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'business_value' => 'float',
        'meeting_duration' => 'integer',
        'meeting_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    /**
     * Get the user who logged the activity
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the chapter the activity belongs to
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * Get the user who created the activity
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the activity
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the dispute associated with this activity
     */
    public function dispute(): HasOne
    {
        return $this->hasOne(NetworkingDispute::class);
    }

    /**
     * Scope a query to only include activities of a specific type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include activities with a specific status
     */
    public function scopeWithStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include activities within a date range
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Check if activity is disputed
     */
    public function isDisputed(): bool
    {
        return $this->status === 'disputed';
    }

    /**
     * Check if activity is verified
     */
    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    /**
     * Check if activity is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Get formatted business value
     */
    public function getFormattedBusinessValue(): string
    {
        return number_format($this->business_value, 2);
    }

    /**
     * Get formatted meeting duration
     */
    public function getFormattedMeetingDuration(): string
    {
        return $this->meeting_duration . ' minutes';
    }

    /**
     * Get activity type label
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            'referral' => 'Networking Referral',
            'tyfcb' => 'Thank You For Closed Business',
            '121' => 'One-to-One Meeting',
            'visitor' => 'Visitor Brought',
            default => ucfirst($this->type)
        };
    }

    /**
     * Get activity status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            'pending' => 'Pending Verification',
            'verified' => 'Verified',
            'disputed' => 'Under Dispute',
            default => ucfirst($this->status)
        };
    }
} 