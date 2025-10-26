<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamificationActivity extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'details',
        'points_earned',
        'badge_id',
        'task_id',
        'lucky_draw_id',
    ];

    /**
     * Get the user that performed the activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the badge associated with the activity.
     */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    /**
     * Get the task associated with the activity.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get the lucky draw associated with the activity.
     */
    public function luckyDraw(): BelongsTo
    {
        return $this->belongsTo(LuckyDraw::class);
    }
} 