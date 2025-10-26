<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'event_type_id',
        'start_time',
        'end_time',
        'location_address',
        'latitude',
        'longitude',
        'capacity',
        'registration_start',
        'registration_end',
        'visibility',
        'status',
        'chapter_id',
        'region_id',
        'created_by_user_id',
        'metadata'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'registration_start' => 'datetime',
        'registration_end' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'capacity' => 'integer',
        'metadata' => 'array'
    ];

    // Visibility levels
    const VISIBILITY_PUBLIC = 'public';
    const VISIBILITY_PRIVATE = 'private';
    const VISIBILITY_CHAPTER = 'chapter';
    const VISIBILITY_REGION = 'region';

    // Status
    const STATUS_DRAFT = 'draft';
    const STATUS_PUBLISHED = 'published';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($event) {
            $event->uuid = (string) Str::uuid();
        });
    }

    /**
     * Get the event type
     */
    public function eventType()
    {
        return $this->belongsTo(EventType::class);
    }

    /**
     * Get the chapter that owns the event
     */
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * Get the region that owns the event
     */
    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * Get the user that created the event
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Get the ticket tiers for the event
     */
    public function ticketTiers()
    {
        return $this->hasMany(EventTicketTier::class);
    }

    /**
     * Get the registrations for the event
     */
    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * Get the attendees for the event
     */
    public function attendees()
    {
        return $this->hasMany(EventAttendance::class);
    }

    /**
     * Scope a query to only include published events
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Scope a query to only include upcoming events
     */
    public function scopeUpcoming($query)
    {
        return $query->where('start_time', '>', now());
    }

    /**
     * Scope a query to only include past events
     */
    public function scopePast($query)
    {
        return $query->where('end_time', '<', now());
    }

    /**
     * Scope a query to only include events in registration period
     */
    public function scopeInRegistrationPeriod($query)
    {
        return $query->where('registration_start', '<=', now())
            ->where('registration_end', '>=', now());
    }

    /**
     * Check if event is in registration period
     */
    public function isInRegistrationPeriod(): bool
    {
        return now()->between($this->registration_start, $this->registration_end);
    }

    /**
     * Check if event is sold out
     */
    public function isSoldOut(): bool
    {
        return $this->registrations()->count() >= $this->capacity;
    }

    /**
     * Get remaining capacity
     */
    public function getRemainingCapacity(): int
    {
        return max(0, $this->capacity - $this->registrations()->count());
    }

    /**
     * Check if a user can register for this event
     */
    public function canBeRegisteredBy(User $user): bool
    {
        if (!$this->isInRegistrationPeriod() || $this->isSoldOut()) {
            return false;
        }

        return match($this->visibility) {
            self::VISIBILITY_PUBLIC => true,
            self::VISIBILITY_PRIVATE => false,
            self::VISIBILITY_CHAPTER => $user->chapters->contains($this->chapter_id),
            self::VISIBILITY_REGION => $user->regions->contains($this->region_id),
            default => false
        };
    }

    /**
     * Get the status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_COMPLETED => 'Completed',
            default => ucfirst($this->status)
        };
    }

    /**
     * Get the visibility label
     */
    public function getVisibilityLabel(): string
    {
        return match($this->visibility) {
            self::VISIBILITY_PUBLIC => 'Public',
            self::VISIBILITY_PRIVATE => 'Private',
            self::VISIBILITY_CHAPTER => 'Chapter Only',
            self::VISIBILITY_REGION => 'Region Only',
            default => ucfirst($this->visibility)
        };
    }

    /**
     * Get the duration in minutes
     */
    public function getDurationInMinutes(): int
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }

    /**
     * Get the formatted duration
     */
    public function getFormattedDuration(): string
    {
        $minutes = $this->getDurationInMinutes();
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0) {
            return sprintf('%d hour%s %d minute%s', 
                $hours, 
                $hours === 1 ? '' : 's',
                $remainingMinutes,
                $remainingMinutes === 1 ? '' : 's'
            );
        }

        return sprintf('%d minute%s', 
            $remainingMinutes,
            $remainingMinutes === 1 ? '' : 's'
        );
    }
} 