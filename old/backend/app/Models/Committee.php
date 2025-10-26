<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Committee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'chapter_id',
        'name',
        'description',
        'type',
        'status',
        'start_date',
        'end_date',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date'
    ];

    protected $appends = [
        'status_label',
        'type_label',
        'is_active',
        'member_count'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($committee) {
            $committee->uuid = (string) Str::uuid();
        });
    }

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function members()
    {
        return $this->belongsToMany(Member::class, 'committee_members')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Query Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    // Attributes
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'active' => 'Active',
            'inactive' => 'Inactive',
            'pending' => 'Pending',
            default => 'Unknown'
        };
    }

    public function getTypeLabelAttribute()
    {
        return match($this->type) {
            'standing' => 'Standing Committee',
            'ad_hoc' => 'Ad Hoc Committee',
            'task_force' => 'Task Force',
            default => 'Unknown'
        };
    }

    public function getIsActiveAttribute()
    {
        return $this->status === 'active';
    }

    public function getMemberCountAttribute()
    {
        return $this->members()->count();
    }

    // Methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isInactive()
    {
        return $this->status === 'inactive';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function hasMember(Member $member)
    {
        return $this->members()->where('member_id', $member->id)->exists();
    }

    public function getMemberRole(Member $member)
    {
        $committeeMember = $this->members()
            ->where('member_id', $member->id)
            ->first();

        return $committeeMember ? $committeeMember->pivot->role : null;
    }

    public function getMembersByRole($role)
    {
        return $this->members()
            ->wherePivot('role', $role)
            ->get();
    }

    public function getLeaders()
    {
        return $this->getMembersByRole('leader');
    }

    public function getCoordinators()
    {
        return $this->getMembersByRole('coordinator');
    }

    public function getRegularMembers()
    {
        return $this->getMembersByRole('member');
    }

    public function getMemberHistory()
    {
        return $this->members()
            ->withPivot(['role', 'joined_at'])
            ->orderBy('pivot_joined_at', 'desc')
            ->get();
    }
} 