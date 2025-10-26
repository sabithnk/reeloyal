<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChapterAnnouncement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chapter_id',
        'user_id',
        'title',
        'content',
        'type',
        'is_pinned',
        'published_at'
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'published_at' => 'datetime'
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

    // Scopes
    public function scopeGeneral($query)
    {
        return $query->where('type', 'general');
    }

    public function scopeLeadership($query)
    {
        return $query->where('type', 'leadership');
    }

    public function scopeNewMembers($query)
    {
        return $query->where('type', 'new_members');
    }

    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeUnpublished($query)
    {
        return $query->whereNull('published_at')
            ->orWhere('published_at', '>', now());
    }

    // Methods
    public function isPublished()
    {
        return !is_null($this->published_at) && $this->published_at <= now();
    }

    public function isPinned()
    {
        return $this->is_pinned;
    }

    public function isGeneral()
    {
        return $this->type === 'general';
    }

    public function isLeadershipOnly()
    {
        return $this->type === 'leadership';
    }

    public function isNewMembersOnly()
    {
        return $this->type === 'new_members';
    }

    public function canBeViewedBy(User $user)
    {
        if ($this->chapter->isMember($user)) {
            if ($this->isLeadershipOnly()) {
                return $this->chapter->isLeadership($user);
            }
            return true;
        }
        return false;
    }

    public function canBeEditedBy(User $user)
    {
        return $this->chapter->canManage($user);
    }

    public function publish()
    {
        if (is_null($this->published_at)) {
            $this->published_at = now();
            $this->save();

            // Notify chapter members
            $this->chapter->members()->active()->each(function ($member) {
                if ($this->canBeViewedBy($member->user)) {
                    $member->user->notify(new NewChapterAnnouncementNotification($this));
                }
            });
        }
    }

    public function unpublish()
    {
        if (!is_null($this->published_at)) {
            $this->published_at = null;
            $this->save();
        }
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($announcement) {
            if (empty($announcement->type)) {
                $announcement->type = 'general';
            }
        });

        static::deleting(function ($announcement) {
            if ($announcement->isPinned()) {
                throw new \Exception('Cannot delete pinned announcements.');
            }
        });
    }
} 