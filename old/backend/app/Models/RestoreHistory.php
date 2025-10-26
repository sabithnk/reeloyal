<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RestoreHistory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'backup_id',
        'status',
        'options',
        'started_at',
        'completed_at',
        'error_message'
    ];

    protected $casts = [
        'options' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    /**
     * Get the backup associated with the restore
     */
    public function backup()
    {
        return $this->belongsTo(Backup::class);
    }

    /**
     * Scope a query to only include completed restores
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include failed restores
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to only include in-progress restores
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Get the status badge HTML
     */
    public function getStatusBadgeAttribute(): string
    {
        $badges = [
            'completed' => 'success',
            'failed' => 'danger',
            'in_progress' => 'warning'
        ];

        $color = $badges[$this->status] ?? 'secondary';
        return "<span class='badge bg-{$color}'>{$this->status}</span>";
    }

    /**
     * Get the duration of the restore
     */
    public function getDurationAttribute(): string
    {
        if (!$this->started_at || !$this->completed_at) {
            return 'N/A';
        }

        $duration = $this->completed_at->diffInSeconds($this->started_at);
        return $this->formatDuration($duration);
    }

    /**
     * Format duration in seconds to human-readable format
     */
    protected function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' seconds';
        }

        $minutes = floor($seconds / 60);
        $seconds = $seconds % 60;

        if ($minutes < 60) {
            return $minutes . ' minutes ' . $seconds . ' seconds';
        }

        $hours = floor($minutes / 60);
        $minutes = $minutes % 60;

        return $hours . ' hours ' . $minutes . ' minutes ' . $seconds . ' seconds';
    }
} 