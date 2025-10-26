<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LuckyDrawWinner extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'lucky_draw_id',
        'lucky_draw_ticket_id',
        'user_id',
        'prize_tier',
        'winning_amount',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'winning_amount' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    /**
     * Get the lucky draw
     */
    public function luckyDraw()
    {
        return $this->belongsTo(LuckyDraw::class);
    }

    /**
     * Get the winning ticket
     */
    public function ticket()
    {
        return $this->belongsTo(LuckyDrawTicket::class, 'lucky_draw_ticket_id');
    }

    /**
     * Get the winning user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the creator of the record
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the last updater of the record
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include winners of a specific prize tier
     */
    public function scopeOfPrizeTier($query, $tier)
    {
        return $query->where('prize_tier', $tier);
    }

    /**
     * Scope a query to only include winners of a specific lucky draw
     */
    public function scopeOfLuckyDraw($query, $luckyDrawId)
    {
        return $query->where('lucky_draw_id', $luckyDrawId);
    }

    /**
     * Get formatted winning amount
     */
    public function getFormattedWinningAmount(): string
    {
        return number_format($this->winning_amount, 2);
    }
} 