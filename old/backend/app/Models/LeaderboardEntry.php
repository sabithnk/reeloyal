<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardEntry extends Model
{
    protected $fillable = [
        'leaderboard_id',
        'user_id',
        'rank',
        'score',
        'metadata'
    ];

    protected $casts = [
        'rank' => 'integer',
        'score' => 'decimal:2',
        'metadata' => 'array'
    ];

    // Relationships
    public function leaderboard()
    {
        return $this->belongsTo(Leaderboard::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeTop($query, $limit = 10)
    {
        return $query->orderBy('rank')->limit($limit);
    }

    public function scopeOfUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Methods
    public function updateScore($newScore)
    {
        $this->score = $newScore;
        $this->save();
    }

    public function updateRank($newRank)
    {
        $this->rank = $newRank;
        $this->save();
    }

    public function getFormattedScore()
    {
        switch ($this->leaderboard->metric) {
            case Leaderboard::METRIC_TOTAL_TYFCB:
            case Leaderboard::METRIC_PURCHASE_VALUE:
                return number_format($this->score, 2);
            
            case Leaderboard::METRIC_REFERRALS:
            case Leaderboard::METRIC_ATTENDANCE:
                return (int) $this->score;
            
            case Leaderboard::METRIC_POINTS:
                return number_format($this->score);
            
            default:
                return $this->score;
        }
    }
} 