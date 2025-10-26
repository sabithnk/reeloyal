<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationLuckyDrawEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'draw_id',
        'user_id',
        'points_spent',
    ];

    protected $casts = [
        'points_spent' => 'integer',
    ];

    public function draw()
    {
        return $this->belongsTo(GamificationLuckyDraw::class, 'draw_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($entry) {
            // Deduct points from user
            $entry->user->decrement('points', $entry->points_spent);
        });
    }
} 