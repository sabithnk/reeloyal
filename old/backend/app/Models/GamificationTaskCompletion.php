<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamificationTaskCompletion extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'user_id',
        'points_earned',
        'metadata',
    ];

    protected $casts = [
        'points_earned' => 'integer',
        'metadata' => 'array',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(GamificationTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($completion) {
            // Add points to user
            $completion->user->increment('points', $completion->points_earned);

            // Check for level up
            $user = $completion->user;
            $currentLevel = $user->level;
            $nextLevel = GamificationLevel::where('level', '>', $currentLevel)
                ->orderBy('level')
                ->first();

            if ($nextLevel && $user->points >= $nextLevel->required_points) {
                $user->update([
                    'level' => $nextLevel->level,
                    'level_reached_at' => now(),
                ]);

                // Trigger level up event
                event(new LevelUpEvent($user, $nextLevel));
            }
        });
    }
} 