<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class BackupSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'frequency',
        'time',
        'retention_days',
        'includes_database',
        'includes_files',
        'includes_config',
        'includes_logs',
        'is_active',
        'next_run',
        'last_run'
    ];

    protected $casts = [
        'includes_database' => 'boolean',
        'includes_files' => 'boolean',
        'includes_config' => 'boolean',
        'includes_logs' => 'boolean',
        'is_active' => 'boolean',
        'next_run' => 'datetime',
        'last_run' => 'datetime'
    ];

    /**
     * Get the backups for this schedule
     */
    public function backups()
    {
        return $this->hasMany(Backup::class, 'schedule_id');
    }

    /**
     * Scope a query to only include active schedules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include due schedules
     */
    public function scopeDue($query)
    {
        return $query->where('next_run', '<=', now());
    }

    /**
     * Get the formatted next run time
     */
    public function getFormattedNextRunAttribute(): string
    {
        return $this->next_run ? $this->next_run->format('Y-m-d H:i:s') : 'N/A';
    }

    /**
     * Get the formatted last run time
     */
    public function getFormattedLastRunAttribute(): string
    {
        return $this->last_run ? $this->last_run->format('Y-m-d H:i:s') : 'N/A';
    }

    /**
     * Get the status badge HTML
     */
    public function getStatusBadgeAttribute(): string
    {
        $color = $this->is_active ? 'success' : 'secondary';
        $status = $this->is_active ? 'Active' : 'Inactive';
        return "<span class='badge bg-{$color}'>{$status}</span>";
    }

    /**
     * Get the frequency badge HTML
     */
    public function getFrequencyBadgeAttribute(): string
    {
        $colors = [
            'hourly' => 'info',
            'daily' => 'primary',
            'weekly' => 'warning',
            'monthly' => 'success'
        ];

        $color = $colors[$this->frequency] ?? 'secondary';
        return "<span class='badge bg-{$color}'>{$this->frequency}</span>";
    }

    /**
     * Get the components included in the backup
     */
    public function getIncludedComponentsAttribute(): array
    {
        $components = [];
        
        if ($this->includes_database) {
            $components[] = 'Database';
        }
        if ($this->includes_files) {
            $components[] = 'Files';
        }
        if ($this->includes_config) {
            $components[] = 'Config';
        }
        if ($this->includes_logs) {
            $components[] = 'Logs';
        }

        return $components;
    }

    /**
     * Check if the schedule is due
     */
    public function isDue(): bool
    {
        return $this->is_active && $this->next_run && $this->next_run <= now();
    }

    /**
     * Get the time until next run
     */
    public function getTimeUntilNextRunAttribute(): string
    {
        if (!$this->next_run) {
            return 'N/A';
        }

        $now = Carbon::now();
        $next = Carbon::parse($this->next_run);

        if ($next->isPast()) {
            return 'Due now';
        }

        $diff = $now->diffForHumans($next, ['parts' => 2]);
        return $diff;
    }
} 