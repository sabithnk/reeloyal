<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamificationLeaderboard extends Model
{
    protected $fillable = [
        'name',
        'type',
        'period',
        'min_participants',
        'description',
        'status'
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(GamificationLeaderboardEntry::class);
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(GamificationLeaderboardReward::class);
    }
} 