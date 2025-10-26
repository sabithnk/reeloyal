<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResourceSuggestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'resource_id',
        'type',
        'title',
        'description',
        'link',
        'attachment_url',
        'status',
        'reviewed_by_user_id',
        'review_notes',
        'rejection_reason',
        'metadata'
    ];

    protected $casts = [
        'metadata' => 'array'
    ];

    // Status
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    /**
     * Get the user that submitted the suggestion
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the resource that was created from this suggestion
     */
    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }

    /**
     * Get the admin that reviewed the suggestion
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /**
     * Scope a query to only include pending suggestions
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include approved suggestions
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Scope a query to only include rejected suggestions
     */
    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    /**
     * Approve the suggestion
     */
    public function approve(int $reviewerId, ?string $notes = null): bool
    {
        $this->status = self::STATUS_APPROVED;
        $this->reviewed_by_user_id = $reviewerId;
        $this->review_notes = $notes;

        return $this->save();
    }

    /**
     * Reject the suggestion
     */
    public function reject(int $reviewerId, string $reason, ?string $notes = null): bool
    {
        $this->status = self::STATUS_REJECTED;
        $this->reviewed_by_user_id = $reviewerId;
        $this->rejection_reason = $reason;
        $this->review_notes = $notes;

        return $this->save();
    }

    /**
     * Get the status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending Review',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default => ucfirst($this->status)
        };
    }

    /**
     * Check if suggestion is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if suggestion is approved
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if suggestion is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
} 