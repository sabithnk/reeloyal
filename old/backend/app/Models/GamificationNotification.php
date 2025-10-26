<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
        'type',
        'trigger_type',
        'scheduled_at',
        'event_type',
        'target_audience',
        'target_level',
        'target_points',
        'target_badge',
        'status',
        'sent_count',
        'read_count',
        'last_sent_at'
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'sent_count' => 'integer',
        'read_count' => 'integer',
        'target_level' => 'integer',
        'target_points' => 'integer',
        'target_badge' => 'integer'
    ];

    public function getTypeColorAttribute()
    {
        $colors = [
            'achievement' => 'success',
            'level_up' => 'primary',
            'reward' => 'warning',
            'task' => 'info',
            'points' => 'danger',
            'badge' => 'secondary',
            'general' => 'dark'
        ];

        return $colors[$this->type] ?? 'secondary';
    }

    public function isActive()
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->trigger_type === 'scheduled') {
            $now = now();
            if ($this->scheduled_at && $now->lt($this->scheduled_at)) {
                return false;
            }
        }

        return true;
    }

    public function shouldTrigger($eventType = null)
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->trigger_type === 'event' && $eventType !== $this->event_type) {
            return false;
        }

        return true;
    }

    public function markAsRead()
    {
        $this->increment('read_count');
    }

    public function getReadRateAttribute()
    {
        if ($this->sent_count === 0) {
            return 0;
        }

        return round(($this->read_count / $this->sent_count) * 100, 1);
    }
} 