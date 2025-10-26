<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationLuckyDrawParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'draw_id',
        'user_id',
        'entry_cost',
    ];

    protected $casts = [
        'entry_cost' => 'integer',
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

        static::created(function ($participant) {
            // Deduct points from user
            $participant->user->decrement('total_points', $participant->entry_cost);
        });
    }
} 