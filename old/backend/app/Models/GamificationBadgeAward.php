<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationBadgeAward extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'badge_id',
        'points_earned',
        'metadata',
    ];

    protected $casts = [
        'points_earned' => 'integer',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function badge()
    {
        return $this->belongsTo(GamificationBadge::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($award) {
            // Update user's total points
            $award->user->increment('total_points', $award->points_earned);

            // Check for level up
            $user = $award->user;
            $currentLevel = $user->level;
            $newLevel = $user->calculateLevel();

            if ($newLevel > $currentLevel) {
                event(new LevelUpEvent($user, $newLevel));
            }
        });
    }
} 