<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'description',
        'chapter_id',
        'created_by_user_id',
        'is_mandatory',
        'is_active',
        'settings',
        'last_message_at'
    ];

    protected $casts = [
        'is_mandatory' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
        'last_message_at' => 'datetime'
    ];

    // Conversation types
    const TYPE_DIRECT = 'direct';
    const TYPE_GROUP = 'group';
    const TYPE_ANNOUNCEMENT = 'announcement';
    const TYPE_FEEDBACK = 'feedback';

    /**
     * Get the chapter that owns the conversation
     */
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * Get the user who created the conversation
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Get the participants in the conversation
     */
    public function participants()
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * Get the messages in the conversation
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the last message in the conversation
     */
    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latest();
    }

    /**
     * Scope a query to only include direct conversations
     */
    public function scopeDirect($query)
    {
        return $query->where('type', self::TYPE_DIRECT);
    }

    /**
     * Scope a query to only include group conversations
     */
    public function scopeGroup($query)
    {
        return $query->where('type', self::TYPE_GROUP);
    }

    /**
     * Scope a query to only include announcement conversations
     */
    public function scopeAnnouncement($query)
    {
        return $query->where('type', self::TYPE_ANNOUNCEMENT);
    }

    /**
     * Scope a query to only include feedback conversations
     */
    public function scopeFeedback($query)
    {
        return $query->where('type', self::TYPE_FEEDBACK);
    }

    /**
     * Scope a query to only include active conversations
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include mandatory conversations
     */
    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Check if a user is a participant in the conversation
     */
    public function hasParticipant(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->exists();
    }

    /**
     * Add a participant to the conversation
     */
    public function addParticipant(User $user, array $attributes = []): ConversationParticipant
    {
        return $this->participants()->create([
            'user_id' => $user->id,
            'role' => $attributes['role'] ?? 'member',
            'is_muted' => $attributes['is_muted'] ?? false,
            'joined_at' => now()
        ]);
    }

    /**
     * Remove a participant from the conversation
     */
    public function removeParticipant(User $user): bool
    {
        if ($this->is_mandatory) {
            return false;
        }

        return $this->participants()->where('user_id', $user->id)->delete();
    }

    /**
     * Mute/unmute a participant
     */
    public function toggleMute(User $user, bool $mute = true): bool
    {
        return $this->participants()
            ->where('user_id', $user->id)
            ->update(['is_muted' => $mute]);
    }

    /**
     * Update the last message timestamp
     */
    public function updateLastMessageAt(): void
    {
        $this->update(['last_message_at' => now()]);
    }

    /**
     * Get unread message count for a user
     */
    public function getUnreadCount(User $user): int
    {
        $lastReadAt = $this->participants()
            ->where('user_id', $user->id)
            ->value('last_read_at');

        return $this->messages()
            ->when($lastReadAt, function ($query) use ($lastReadAt) {
                return $query->where('created_at', '>', $lastReadAt);
            })
            ->count();
    }

    /**
     * Mark messages as read for a user
     */
    public function markAsRead(User $user): void
    {
        $this->participants()
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);
    }

    /**
     * Get the other participant in a direct conversation
     */
    public function getOtherParticipant(User $user): ?User
    {
        if ($this->type !== self::TYPE_DIRECT) {
            return null;
        }

        return $this->participants()
            ->where('user_id', '!=', $user->id)
            ->first()
            ?->user;
    }
} 