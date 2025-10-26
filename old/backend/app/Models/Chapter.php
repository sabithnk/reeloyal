<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Chapter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'description',
        'business_id',
        'leader_id',
        'logo',
        'cover_image',
        'meeting_schedule',
        'meeting_location',
        'is_active',
        'settings',
        'member_count',
        'event_count'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
        'meeting_schedule' => 'array',
        'member_count' => 'integer',
        'event_count' => 'integer'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($chapter) {
            $chapter->uuid = (string) Str::uuid();
        });
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'chapter_members')
            ->withPivot('role', 'joined_at', 'status')
            ->withTimestamps();
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function announcements()
    {
        return $this->hasMany(Announcement::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByBusiness($query, $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function activate()
    {
        $this->update(['is_active' => true]);
    }

    public function deactivate()
    {
        $this->update(['is_active' => false]);
    }

    public function addMember(User $user, string $role = 'member')
    {
        $this->members()->attach($user->id, [
            'role' => $role,
            'joined_at' => now(),
            'status' => 'active'
        ]);
        $this->increment('member_count');
    }

    public function removeMember(User $user)
    {
        $this->members()->detach($user->id);
        $this->decrement('member_count');
    }

    public function updateMemberRole(User $user, string $role)
    {
        $this->members()->updateExistingPivot($user->id, ['role' => $role]);
    }

    public function updateSettings(array $settings)
    {
        $this->update(['settings' => array_merge($this->settings ?? [], $settings)]);
    }

    public function incrementEventCount()
    {
        $this->increment('event_count');
    }

    public function decrementEventCount()
    {
        $this->decrement('event_count');
    }
} 