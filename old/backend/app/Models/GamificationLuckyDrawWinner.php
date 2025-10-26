<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationLuckyDrawWinner extends Model
{
    use HasFactory;

    protected $fillable = [
        'draw_id',
        'user_id',
        'prize_description',
    ];

    protected $casts = [
        'prize_value' => 'decimal:2',
        'claimed_at' => 'datetime',
    ];

    public function draw()
    {
        return $this->belongsTo(GamificationLuckyDraw::class, 'draw_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isClaimed()
    {
        return !is_null($this->claimed_at);
    }

    public function claim()
    {
        if (!$this->isClaimed()) {
            $this->update(['claimed_at' => now()]);
            return true;
        }
        return false;
    }

    public function getPrizeValueFormattedAttribute()
    {
        return number_format($this->prize_value, 2);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($winner) {
            // Notify user about winning
            $winner->user->notify(new LuckyDrawWinnerNotification($winner));
        });
    }
} 