<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageReadReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'user_id',
        'read_at'
    ];

    protected $casts = [
        'read_at' => 'datetime'
    ];

    /**
     * Get the message that owns the read receipt
     */
    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Get the user that owns the read receipt
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include recent read receipts
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('read_at', '>=', now()->subDays($days));
    }

    /**
     * Get the time elapsed since the message was read
     */
    public function getTimeElapsed(): string
    {
        return $this->read_at->diffForHumans();
    }
} 