<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationLuckyDraw extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'start_date',
        'end_date',
        'entry_cost',
        'max_participants',
        'number_of_winners',
        'prize_description',
        'status',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'entry_cost' => 'integer',
        'max_participants' => 'integer',
        'number_of_winners' => 'integer',
    ];

    public function participants()
    {
        return $this->hasMany(GamificationLuckyDrawParticipant::class, 'draw_id');
    }

    public function winners()
    {
        return $this->hasMany(GamificationLuckyDrawWinner::class, 'draw_id');
    }

    public function isActive()
    {
        return $this->status === 'active' && 
               now()->between($this->start_date, $this->end_date);
    }

    public function canAcceptParticipants()
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->max_participants && 
            $this->participants()->count() >= $this->max_participants) {
            return false;
        }

        return true;
    }

    public function getParticipantsCountAttribute()
    {
        return $this->participants()->count();
    }

    public function getWinnersCountAttribute()
    {
        return $this->winners()->count();
    }
} 