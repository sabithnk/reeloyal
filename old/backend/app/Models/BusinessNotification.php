<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessNotification extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'type',
        'title',
        'content',
        'priority',
        'status',
        'data',
        'recipients',
        'channels',
        'scheduled_at',
        'expires_at',
        'sent_at',
        'read_at',
        'archived_at'
    ];

    protected $casts = [
        'data' => 'array',
        'recipients' => 'array',
        'channels' => 'array',
        'scheduled_at' => 'datetime',
        'expires_at' => 'datetime',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'archived_at' => 'datetime'
    ];

    const TYPES = [
        'order' => 'Order Notification',
        'review' => 'Review Notification',
        'staff' => 'Staff Notification',
        'inventory' => 'Inventory Notification',
        'payment' => 'Payment Notification',
        'system' => 'System Notification',
        'promotion' => 'Promotion Notification',
        'customer' => 'Customer Notification',
        'appointment' => 'Appointment Notification',
        'delivery' => 'Delivery Notification'
    ];

    const PRIORITIES = [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent'
    ];

    const STATUSES = [
        'unread' => 'Unread',
        'read' => 'Read',
        'archived' => 'Archived'
    ];

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function notificationRecipients()
    {
        return $this->hasMany(NotificationRecipient::class);
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_at')
                    ->where('scheduled_at', '>', now())
                    ->whereNull('sent_at');
    }

    public function scopePending($query)
    {
        return $query->whereNull('scheduled_at')
                    ->whereNull('sent_at');
    }

    public function scopeSent($query)
    {
        return $query->whereNotNull('sent_at');
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expires_at')
                    ->where('expires_at', '<', now());
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeUnarchived($query)
    {
        return $query->whereNull('archived_at');
    }

    // Methods
    public function isScheduled()
    {
        return $this->scheduled_at !== null;
    }

    public function isPending()
    {
        return $this->scheduled_at === null && $this->sent_at === null;
    }

    public function isSent()
    {
        return $this->sent_at !== null;
    }

    public function isExpired()
    {
        return $this->expires_at !== null && $this->expires_at < now();
    }

    public function isRead()
    {
        return $this->read_at !== null;
    }

    public function isArchived()
    {
        return $this->archived_at !== null;
    }

    public function markAsSent()
    {
        $this->status = 'sent';
        $this->sent_at = now();
        $this->save();
    }

    public function markAsRead()
    {
        $this->read_at = now();
        $this->save();
    }

    public function markAsUnread()
    {
        $this->read_at = null;
        $this->save();
    }

    public function archive()
    {
        $this->archived_at = now();
        $this->save();
    }

    public function unarchive()
    {
        $this->archived_at = null;
        $this->save();
    }

    public function schedule($datetime)
    {
        $this->scheduled_at = $datetime;
        $this->status = 'scheduled';
        $this->save();
    }

    public function unschedule()
    {
        $this->scheduled_at = null;
        $this->status = 'pending';
        $this->save();
    }

    public function addRecipient($recipient)
    {
        $recipients = $this->recipients ?? [];
        if (!in_array($recipient, $recipients)) {
            $recipients[] = $recipient;
            $this->recipients = $recipients;
            $this->save();
        }
    }

    public function removeRecipient($recipient)
    {
        $recipients = $this->recipients ?? [];
        if (($key = array_search($recipient, $recipients)) !== false) {
            unset($recipients[$key]);
            $this->recipients = array_values($recipients);
            $this->save();
        }
    }

    public function addChannel($channel)
    {
        $channels = $this->channels ?? [];
        if (!in_array($channel, $channels)) {
            $channels[] = $channel;
            $this->channels = $channels;
            $this->save();
        }
    }

    public function removeChannel($channel)
    {
        $channels = $this->channels ?? [];
        if (($key = array_search($channel, $channels)) !== false) {
            unset($channels[$key]);
            $this->channels = array_values($channels);
            $this->save();
        }
    }

    public function getData($key = null, $default = null)
    {
        if ($key === null) {
            return $this->data;
        }

        return $this->data[$key] ?? $default;
    }

    public function setData($key, $value)
    {
        $data = $this->data ?? [];
        $data[$key] = $value;
        $this->data = $data;
        $this->save();
    }

    // Static Methods
    public static function getTypes()
    {
        return self::TYPES;
    }

    public static function getPriorities()
    {
        return self::PRIORITIES;
    }

    public static function getStatuses()
    {
        return self::STATUSES;
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($notification) {
            if (empty($notification->status)) {
                $notification->status = 'pending';
            }
        });

        static::created(function ($notification) {
            // Notify business owner
            $notification->business->owner->notify(new BusinessNotificationCreated($notification));

            // Notify staff if broadcast
            if ($notification->is_broadcast) {
                foreach ($notification->business->staff as $staff) {
                    $staff->user->notify(new BusinessNotificationCreated($notification));
                }
            }

            // Notify specific recipients
            if ($notification->recipients) {
                foreach ($notification->recipients as $userId) {
                    $user = User::find($userId);
                    if ($user) {
                        $user->notify(new BusinessNotificationCreated($notification));
                    }
                }
            }
        });

        static::updated(function ($notification) {
            if ($notification->isDirty('status')) {
                // Notify about status change
                $notification->business->owner->notify(new BusinessNotificationStatusChanged($notification));
            }
        });
    }
} 