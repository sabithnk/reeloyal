<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VerificationTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'type',
        'points_reward',
        'wallet_type',
        'is_active',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'points_reward' => 'float',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    /**
     * Get the user verification tasks for this task
     */
    public function userVerificationTasks()
    {
        return $this->hasMany(UserVerificationTask::class);
    }

    /**
     * Get the creator of the task
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the last updater of the task
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include active tasks
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include tasks of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Check if the task is active
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Activate the task
     */
    public function activate(): bool
    {
        return $this->update(['is_active' => true]);
    }

    /**
     * Deactivate the task
     */
    public function deactivate(): bool
    {
        return $this->update(['is_active' => false]);
    }
} 