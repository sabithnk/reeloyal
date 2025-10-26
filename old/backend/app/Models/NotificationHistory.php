<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NotificationHistory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'preference_id',
        'type',
        'title',
        'message',
        'data',
        'status',
        'sent_at'
    ];

    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime'
    ];

    /**
     * Get the notification preference associated with this history
     */
    public function preference()
    {
        return $this->belongsTo(NotificationPreference::class, 'preference_id');
    }

    /**
     * Get the status badge HTML
     */
    public function getStatusBadgeAttribute(): string
    {
        $colors = [
            'sent' => 'success',
            'failed' => 'danger',
            'pending' => 'warning'
        ];

        $color = $colors[$this->status] ?? 'secondary';
        return "<span class='badge bg-{$color}'>{$this->status}</span>";
    }

    /**
     * Get the type badge HTML
     */
    public function getTypeBadgeAttribute(): string
    {
        $colors = [
            'backup_complete' => 'success',
            'backup_failed' => 'danger',
            'schedule_due' => 'warning',
            'storage_warning' => 'warning'
        ];

        $color = $colors[$this->type] ?? 'secondary';
        $label = ucfirst(str_replace('_', ' ', $this->type));
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get formatted sent time
     */
    public function getFormattedSentTimeAttribute(): string
    {
        return $this->sent_at ? $this->sent_at->format('Y-m-d H:i:s') : 'N/A';
    }

    /**
     * Get time ago
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->sent_at ? $this->sent_at->diffForHumans() : 'N/A';
    }

    /**
     * Scope a query to only include sent notifications
     */
    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope a query to only include failed notifications
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to only include pending notifications
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
} 