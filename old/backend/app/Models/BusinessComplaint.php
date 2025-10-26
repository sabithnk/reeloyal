<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessComplaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'type',
        'title',
        'description',
        'status',
        'priority',
        'assigned_to',
        'resolved_at',
        'resolution_notes',
        'attachments'
    ];

    protected $casts = [
        'attachments' => 'array',
        'resolved_at' => 'datetime'
    ];

    // Complaint types
    const TYPE_PRODUCT = 'product';
    const TYPE_SERVICE = 'service';
    const TYPE_BEHAVIOR = 'behavior';
    const TYPE_SAFETY = 'safety';
    const TYPE_OTHER = 'other';

    // Status types
    const STATUS_PENDING = 'pending';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';
    const STATUS_REJECTED = 'rejected';

    // Priority levels
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function responses()
    {
        return $this->hasMany(BusinessComplaintResponse::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeClosed($query)
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Methods
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isInProgress()
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isResolved()
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function isClosed()
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isRejected()
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function getAttachmentUrls()
    {
        return array_map(function ($attachment) {
            return asset('storage/' . $attachment);
        }, $this->attachments ?? []);
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::created(function ($complaint) {
            // Notify business owner
            $complaint->business->owner->notify(new ComplaintCreated($complaint));
        });

        static::updated(function ($complaint) {
            if ($complaint->isDirty('status')) {
                // Notify relevant parties based on status change
                switch ($complaint->status) {
                    case self::STATUS_IN_PROGRESS:
                        $complaint->user->notify(new ComplaintInProgress($complaint));
                        break;
                    case self::STATUS_RESOLVED:
                        $complaint->user->notify(new ComplaintResolved($complaint));
                        break;
                    case self::STATUS_CLOSED:
                        $complaint->user->notify(new ComplaintClosed($complaint));
                        break;
                    case self::STATUS_REJECTED:
                        $complaint->user->notify(new ComplaintRejected($complaint));
                        break;
                }
            }
        });
    }
} 