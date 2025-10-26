<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class ChapterEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chapter_id',
        'title',
        'description',
        'event_type',
        'start_time',
        'end_time',
        'location_type',
        'location_details',
        'virtual_meeting_link',
        'max_participants',
        'status',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_end_date',
        'budget',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'recurrence_end_date' => 'datetime',
        'is_recurring' => 'boolean',
        'budget' => 'decimal:2'
    ];

    // Event Types
    const TYPE_MEETING = 'meeting';
    const TYPE_WORKSHOP = 'workshop';
    const TYPE_NETWORKING = 'networking';
    const TYPE_WEBINAR = 'webinar';
    const TYPE_CONFERENCE = 'conference';

    // Event Statuses
    const STATUS_DRAFT = 'draft';
    const STATUS_UPCOMING = 'upcoming';
    const STATUS_ONGOING = 'ongoing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Location Types
    const LOCATION_PHYSICAL = 'physical';
    const LOCATION_VIRTUAL = 'virtual';
    const LOCATION_HYBRID = 'hybrid';

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function resources()
    {
        return $this->hasMany(EventResource::class);
    }

    public function agenda()
    {
        return $this->hasMany(EventAgenda::class);
    }

    public function budget()
    {
        return $this->hasOne(EventBudget::class);
    }

    public function feedback()
    {
        return $this->hasMany(EventFeedback::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Scopes
    public function scopeUpcoming($query)
    {
        return $query->where('start_time', '>', now())
                    ->where('status', self::STATUS_UPCOMING);
    }

    public function scopeOngoing($query)
    {
        return $query->where('start_time', '<=', now())
                    ->where('end_time', '>=', now())
                    ->where('status', self::STATUS_ONGOING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('end_time', '<', now())
                    ->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    // Accessors & Mutators
    public function getRegistrationCountAttribute()
    {
        return $this->registrations()->count();
    }

    public function getAvailableSpotsAttribute()
    {
        return max(0, $this->max_participants - $this->registration_count);
    }

    public function getIsFullAttribute()
    {
        return $this->available_spots === 0;
    }

    public function getDurationAttribute()
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }

    public function getIsVirtualAttribute()
    {
        return in_array($this->location_type, [self::LOCATION_VIRTUAL, self::LOCATION_HYBRID]);
    }

    public function getIsPhysicalAttribute()
    {
        return in_array($this->location_type, [self::LOCATION_PHYSICAL, self::LOCATION_HYBRID]);
    }

    // Methods
    public function canRegister(User $user)
    {
        if ($this->status !== self::STATUS_UPCOMING) {
            return false;
        }

        if ($this->isFull) {
            return false;
        }

        return !$this->registrations()->where('user_id', $user->id)->exists();
    }

    public function register(User $user)
    {
        if (!$this->canRegister($user)) {
            return false;
        }

        return $this->registrations()->create([
            'user_id' => $user->id,
            'status' => EventRegistration::STATUS_REGISTERED
        ]);
    }

    public function cancel()
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return false;
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
        
        // Notify all registered participants
        $this->notifyParticipants('event_cancelled');
        
        return true;
    }

    public function complete()
    {
        if ($this->status !== self::STATUS_ONGOING) {
            return false;
        }

        $this->update(['status' => self::STATUS_COMPLETED]);
        
        // Send feedback requests to participants
        $this->requestFeedback();
        
        return true;
    }

    public function start()
    {
        if ($this->status !== self::STATUS_UPCOMING) {
            return false;
        }

        $this->update(['status' => self::STATUS_ONGOING]);
        
        // Notify participants that the event has started
        $this->notifyParticipants('event_started');
        
        return true;
    }

    protected function notifyParticipants($type)
    {
        $this->registrations()->with('user')->get()->each(function ($registration) use ($type) {
            $registration->user->notify(new EventNotification($this, $type));
        });
    }

    protected function requestFeedback()
    {
        $this->registrations()->with('user')->get()->each(function ($registration) {
            $registration->user->notify(new EventFeedbackRequest($this));
        });
    }

    // Static Methods
    public static function getEventTypes()
    {
        return [
            self::TYPE_MEETING => 'Meeting',
            self::TYPE_WORKSHOP => 'Workshop',
            self::TYPE_NETWORKING => 'Networking Event',
            self::TYPE_WEBINAR => 'Webinar',
            self::TYPE_CONFERENCE => 'Conference'
        ];
    }

    public static function getStatuses()
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_UPCOMING => 'Upcoming',
            self::STATUS_ONGOING => 'Ongoing',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled'
        ];
    }

    public static function getLocationTypes()
    {
        return [
            self::LOCATION_PHYSICAL => 'Physical Location',
            self::LOCATION_VIRTUAL => 'Virtual Meeting',
            self::LOCATION_HYBRID => 'Hybrid (Physical + Virtual)'
        ];
    }
} 