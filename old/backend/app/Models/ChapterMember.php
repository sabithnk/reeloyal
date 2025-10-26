<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChapterMember extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chapter_id',
        'user_id',
        'role_id',
        'status',
        'joined_at',
        'role_start_date',
        'role_end_date',
        'settings'
    ];

    protected $casts = [
        'settings' => 'array',
        'joined_at' => 'date',
        'role_start_date' => 'date',
        'role_end_date' => 'date'
    ];

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function role()
    {
        return $this->belongsTo(ChapterRole::class, 'role_id');
    }

    public function attendances()
    {
        return $this->hasMany(ChapterAttendance::class, 'user_id', 'user_id')
            ->whereHas('event', function ($query) {
                $query->where('chapter_id', $this->chapter_id);
            });
    }

    public function networkingActivities()
    {
        return $this->hasMany(ChapterNetworkingActivity::class, 'user_id', 'user_id')
            ->whereHas('event', function ($query) {
                $query->where('chapter_id', $this->chapter_id);
            });
    }

    public function leaveRequests()
    {
        return $this->hasMany(ChapterLeaveRequest::class, 'user_id', 'user_id')
            ->where('chapter_id', $this->chapter_id);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeOnLeave($query)
    {
        return $query->where('status', 'on_leave');
    }

    public function scopeLeadership($query)
    {
        return $query->whereHas('role', function ($query) {
            $query->where('is_leadership', true);
        });
    }

    // Methods
    public function getAttendancePercentage($period = 6)
    {
        $events = $this->chapter->events()
            ->where('type', 'regular_meeting')
            ->where('start_time', '>=', now()->subMonths($period))
            ->where('status', 'completed')
            ->count();

        if ($events === 0) {
            return 0;
        }

        $attendance = $this->attendances()
            ->whereHas('event', function ($query) use ($period) {
                $query->where('type', 'regular_meeting')
                    ->where('start_time', '>=', now()->subMonths($period))
                    ->where('status', 'completed');
            })
            ->where('status', 'present')
            ->count();

        return round(($attendance / $events) * 100, 2);
    }

    public function getNetworkingStats($period = 6)
    {
        $activities = $this->networkingActivities()
            ->whereHas('event', function ($query) use ($period) {
                $query->where('start_time', '>=', now()->subMonths($period));
            })
            ->get()
            ->groupBy('type');

        return [
            'referrals_given' => $activities['referral_given']->count() ?? 0,
            'tyfcb_given' => $activities['tyfcb_given']->count() ?? 0,
            'one_on_ones' => $activities['one_on_one']->count() ?? 0,
            'visitors_brought' => $activities['visitor_brought']->count() ?? 0,
            'total_tyfcb_value' => $activities['tyfcb_given']->sum('tyfcb_value') ?? 0
        ];
    }

    public function isOnLeave()
    {
        return $this->status === 'on_leave' || $this->leaveRequests()
            ->where('status', 'approved')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->exists();
    }

    public function isLeadership()
    {
        return $this->role && $this->role->is_leadership;
    }

    public function canManageChapter()
    {
        return $this->isLeadership() || $this->user->hasRole(['super_admin', 'regional_admin']);
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($member) {
            if (empty($member->joined_at)) {
                $member->joined_at = now();
            }
        });

        static::updating(function ($member) {
            if ($member->isDirty('role_id')) {
                $member->role_start_date = now();
                if ($member->role && $member->role->term_length_months) {
                    $member->role_end_date = now()->addMonths($member->role->term_length_months);
                }
            }
        });
    }
} 