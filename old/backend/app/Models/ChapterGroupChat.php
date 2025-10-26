<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChapterGroupChat extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chapter_id',
        'name',
        'type',
        'is_mandatory',
        'settings'
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'settings' => 'array'
    ];

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function messages()
    {
        return $this->hasMany(ChapterGroupChatMessage::class, 'chat_id');
    }

    public function participants()
    {
        return $this->hasMany(ChapterGroupChatParticipant::class, 'chat_id');
    }

    // Scopes
    public function scopeGeneral($query)
    {
        return $query->where('type', 'general');
    }

    public function scopeTopic($query)
    {
        return $query->where('type', 'topic');
    }

    public function scopeLeadership($query)
    {
        return $query->where('type', 'leadership');
    }

    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    public function scopeOptional($query)
    {
        return $query->where('is_mandatory', false);
    }

    // Methods
    public function isGeneral()
    {
        return $this->type === 'general';
    }

    public function isTopic()
    {
        return $this->type === 'topic';
    }

    public function isLeadership()
    {
        return $this->type === 'leadership';
    }

    public function isMandatory()
    {
        return $this->is_mandatory;
    }

    public function canBeJoinedBy(User $user)
    {
        if ($this->isLeadership()) {
            return $this->chapter->isLeadership($user);
        }
        return $this->chapter->isMember($user);
    }

    public function canBeCreatedBy(User $user)
    {
        return $this->chapter->canManage($user);
    }

    public function canBeDeletedBy(User $user)
    {
        if ($this->isMandatory()) {
            return false;
        }
        return $this->chapter->canManage($user);
    }

    public function getActiveParticipantsCount()
    {
        return $this->participants()
            ->where('status', 'active')
            ->count();
    }

    public function getUnreadMessagesCount(User $user)
    {
        return $this->messages()
            ->where('created_at', '>', $this->participants()
                ->where('user_id', $user->id)
                ->value('last_read_at') ?? now()->subYears(100))
            ->count();
    }

    public function markAsRead(User $user)
    {
        $this->participants()
            ->updateOrCreate(
                ['user_id' => $user->id],
                ['last_read_at' => now()]
            );
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($chat) {
            if (empty($chat->type)) {
                $chat->type = 'general';
            }
        });

        static::deleting(function ($chat) {
            if ($chat->isMandatory()) {
                throw new \Exception('Cannot delete mandatory chat.');
            }
        });
    }
} 