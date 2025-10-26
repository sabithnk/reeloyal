<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChapterAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_event_id',
        'user_id',
        'status',
        'substitute_id',
        'notes',
        'checked_in_at',
        'checked_in_by'
    ];

    protected $casts = [
        'checked_in_at' => 'datetime'
    ];

    // Relationships
    public function event()
    {
        return $this->belongsTo(ChapterEvent::class, 'chapter_event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function substitute()
    {
        return $this->belongsTo(User::class, 'substitute_id');
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    // Scopes
    public function scopePresent($query)
    {
        return $query->where('status', 'present');
    }

    public function scopeAbsent($query)
    {
        return $query->where('status', 'absent');
    }

    public function scopeSubstitute($query)
    {
        return $query->where('status', 'substitute');
    }

    public function scopeCheckedInByUser($query)
    {
        return $query->whereNotNull('checked_in_at');
    }

    public function scopeCheckedInByManager($query)
    {
        return $query->whereNotNull('checked_in_by');
    }

    // Methods
    public function isPresent()
    {
        return $this->status === 'present';
    }

    public function isAbsent()
    {
        return $this->status === 'absent';
    }

    public function isSubstitute()
    {
        return $this->status === 'substitute';
    }

    public function wasCheckedInByUser()
    {
        return !is_null($this->checked_in_at);
    }

    public function wasCheckedInByManager()
    {
        return !is_null($this->checked_in_by);
    }

    public function canBeEditedBy(User $user)
    {
        if ($this->event->chapter->canManage($user)) {
            return true;
        }

        if ($user->id === $this->user_id) {
            return $this->event->isCheckInOpen();
        }

        return false;
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($attendance) {
            if ($attendance->wasCheckedInByUser()) {
                $attendance->checked_in_at = now();
            }
        });

        static::updating(function ($attendance) {
            if ($attendance->isDirty('status')) {
                // Notify chapter manager of status change
                $attendance->event->chapter->members()
                    ->leadership()
                    ->each(function ($member) use ($attendance) {
                        $member->user->notify(new AttendanceStatusChangedNotification($attendance));
                    });
            }
        });
    }
} 