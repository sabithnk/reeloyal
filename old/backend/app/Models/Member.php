<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'chapter_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'date_of_birth',
        'gender',
        'occupation',
        'company',
        'position',
        'bio',
        'profile_photo',
        'membership_status',
        'membership_type',
        'membership_start_date',
        'membership_end_date',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'membership_start_date' => 'date',
        'membership_end_date' => 'date',
    ];

    protected $appends = [
        'full_name',
        'age',
        'membership_status_label',
        'membership_type_label',
        'is_active'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($member) {
            $member->uuid = (string) Str::uuid();
        });
    }

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function events()
    {
        return $this->belongsToMany(Event::class, 'event_attendees')
            ->withPivot(['status', 'registered_at', 'attended_at', 'notes'])
            ->withTimestamps();
    }

    public function committees()
    {
        return $this->belongsToMany(Committee::class, 'committee_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    // Query Scopes
    public function scopeActive($query)
    {
        return $query->where('membership_status', 'active');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('membership_type', $type);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('membership_status', $status);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        });
    }

    // Attributes
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getAgeAttribute()
    {
        return $this->date_of_birth ? $this->date_of_birth->age : null;
    }

    public function getMembershipStatusLabelAttribute()
    {
        return ucfirst($this->membership_status);
    }

    public function getMembershipTypeLabelAttribute()
    {
        return ucfirst($this->membership_type);
    }

    public function getIsActiveAttribute()
    {
        return $this->membership_status === 'active' && 
            (!$this->membership_end_date || $this->membership_end_date->isFuture());
    }

    public function getProfilePhotoUrlAttribute()
    {
        return $this->profile_photo 
            ? asset('storage/' . $this->profile_photo)
            : asset('images/default-avatar.png');
    }

    public function getMembershipStatusColorAttribute()
    {
        return match($this->membership_status) {
            'active' => 'green',
            'inactive' => 'red',
            'pending' => 'yellow',
            'suspended' => 'orange',
            default => 'gray'
        };
    }

    public function getMembershipTypeColorAttribute()
    {
        return match($this->membership_type) {
            'regular' => 'blue',
            'student' => 'purple',
            'honorary' => 'gold',
            'lifetime' => 'green',
            default => 'gray'
        };
    }

    // Methods
    public function isCommitteeMember(Committee $committee)
    {
        return $this->committees()->where('committee_id', $committee->id)->exists();
    }

    public function getCommitteeRole(Committee $committee)
    {
        return $this->committees()
            ->where('committee_id', $committee->id)
            ->first()
            ?->pivot
            ->role;
    }

    public function getEventAttendance(Event $event)
    {
        return $this->events()
            ->where('event_id', $event->id)
            ->first()
            ?->pivot
            ->status;
    }

    public function getTotalContributions()
    {
        return $this->contributions()->sum('amount');
    }

    public function getContributionHistory()
    {
        return $this->contributions()
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getEventHistory()
    {
        return $this->events()
            ->orderBy('start_date', 'desc')
            ->get();
    }

    public function getCommitteeHistory()
    {
        return $this->committees()
            ->orderBy('joined_at', 'desc')
            ->get();
    }
} 