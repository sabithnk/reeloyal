<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConversationParticipant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'role',
        'is_muted',
        'last_read_at',
        'joined_at'
    ];

    protected $casts = [
        'is_muted' => 'boolean',
        'last_read_at' => 'datetime',
        'joined_at' => 'datetime'
    ];

    // Participant roles
    const ROLE_MEMBER = 'member';
    const ROLE_ADMIN = 'admin';
    const ROLE_MODERATOR = 'moderator';

    /**
     * Get the conversation that owns the participant
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the user that owns the participant
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include admins
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    /**
     * Scope a query to only include moderators
     */
    public function scopeModerators($query)
    {
        return $query->where('role', self::ROLE_MODERATOR);
    }

    /**
     * Scope a query to only include muted participants
     */
    public function scopeMuted($query)
    {
        return $query->where('is_muted', true);
    }

    /**
     * Check if the participant is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check if the participant is a moderator
     */
    public function isModerator(): bool
    {
        return $this->role === self::ROLE_MODERATOR;
    }

    /**
     * Check if the participant can moderate the conversation
     */
    public function canModerate(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_MODERATOR]);
    }

    /**
     * Update the last read timestamp
     */
    public function updateLastReadAt(): void
    {
        $this->update(['last_read_at' => now()]);
    }

    /**
     * Toggle mute status
     */
    public function toggleMute(): bool
    {
        return $this->update(['is_muted' => !$this->is_muted]);
    }

    /**
     * Promote to admin
     */
    public function promoteToAdmin(): bool
    {
        return $this->update(['role' => self::ROLE_ADMIN]);
    }

    /**
     * Promote to moderator
     */
    public function promoteToModerator(): bool
    {
        return $this->update(['role' => self::ROLE_MODERATOR]);
    }

    /**
     * Demote to member
     */
    public function demoteToMember(): bool
    {
        return $this->update(['role' => self::ROLE_MEMBER]);
    }
} 