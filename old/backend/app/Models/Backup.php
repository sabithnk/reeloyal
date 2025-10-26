<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Backup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'description',
        'filename',
        'size',
        'status',
        'error_message',
        'parent_id',
        'verification_status',
        'verification_date',
        'verification_details'
    ];

    protected $casts = [
        'size' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'verification_date' => 'datetime',
        'verification_details' => 'array'
    ];

    /**
     * Get the parent backup if this is a restore
     */
    public function parent()
    {
        return $this->belongsTo(Backup::class, 'parent_id');
    }

    /**
     * Get the restore operations for this backup
     */
    public function restores()
    {
        return $this->hasMany(Backup::class, 'parent_id');
    }

    /**
     * Scope a query to only include completed backups
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include failed backups
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to only include in-progress backups
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope a query to only include restore operations
     */
    public function scopeRestores($query)
    {
        return $query->where('type', 'restore');
    }

    /**
     * Scope a query to only include verified backups
     */
    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'verified');
    }

    /**
     * Scope a query to only include unverified backups
     */
    public function scopeUnverified($query)
    {
        return $query->whereNull('verification_status')
            ->orWhere('verification_status', 'failed');
    }

    /**
     * Get the formatted size attribute
     */
    public function getFormattedSizeAttribute()
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;

        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return round($bytes, 2) . ' ' . $units[$index];
    }

    /**
     * Get the verification status badge
     */
    public function getVerificationStatusBadgeAttribute()
    {
        return match($this->verification_status) {
            'verified' => '<span class="status-badge verified">Verified</span>',
            'failed' => '<span class="status-badge failed">Failed</span>',
            default => '<span class="status-badge pending">Pending</span>'
        };
    }

    /**
     * Check if the backup is verified
     */
    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    /**
     * Get the verification report
     */
    public function getVerificationReport(): array
    {
        return app(BackupVerificationService::class)->generateReport($this);
    }
} 