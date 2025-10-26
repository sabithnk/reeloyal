<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamificationLeaderboardReward extends Model
{
    protected $fillable = [
        'leaderboard_id',
        'rank',
        'points'
    ];

    public function leaderboard(): BelongsTo
    {
        return $this->belongsTo(GamificationLeaderboard::class);
    }
} 