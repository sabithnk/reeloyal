<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'type',
        'data',
        'read_at'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime'
    ];

    /**
     * Get the user that owns the notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope a query to only include read notifications.
     */
    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Mark the notification as read.
     */
    public function markAsRead(): bool
    {
        return $this->update(['read_at' => now()]);
    }

    /**
     * Mark the notification as unread.
     */
    public function markAsUnread(): bool
    {
        return $this->update(['read_at' => null]);
    }

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function isRead()
    {
        return $this->read_at !== null;
    }

    public function isUnread()
    {
        return $this->read_at === null;
    }

    public static function createNotification($notifiable, $type, $data)
    {
        return static::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => $type,
            'data' => $data,
            'notifiable_type' => get_class($notifiable),
            'notifiable_id' => $notifiable->id
        ]);
    }

    public function getIcon()
    {
        return match($this->type) {
            'contribution' => 'fas fa-dollar-sign',
            'member' => 'fas fa-user',
            'event' => 'fas fa-calendar',
            'committee' => 'fas fa-users',
            'report' => 'fas fa-file-alt',
            default => 'fas fa-bell'
        };
    }

    public function getColor()
    {
        return match($this->type) {
            'contribution' => 'success',
            'member' => 'info',
            'event' => 'warning',
            'committee' => 'primary',
            'report' => 'secondary',
            default => 'default'
        };
    }
} 