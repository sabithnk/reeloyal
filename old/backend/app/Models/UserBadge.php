<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBadge extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'badge_id',
        'earned_at'
    ];

    protected $casts = [
        'earned_at' => 'datetime'
    ];

    /**
     * Get the user that earned the badge.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the badge that was earned.
     */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    /**
     * Check if the badge was earned recently.
     */
    public function isRecentlyEarned(int $days = 7): bool
    {
        return $this->earned_at->diffInDays(now()) <= $days;
    }

    /**
     * Get the time elapsed since earning the badge.
     */
    public function getTimeElapsed(): string
    {
        return $this->earned_at->diffForHumans();
    }
} 