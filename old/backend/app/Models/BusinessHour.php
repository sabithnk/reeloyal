<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessHour extends Model
{
    protected $fillable = [
        'business_id',
        'day',
        'open_time',
        'close_time',
        'is_closed',
    ];

    protected $casts = [
        'is_closed' => 'boolean',
        'open_time' => 'datetime',
        'close_time' => 'datetime',
    ];

    /**
     * Get the business that owns the hours
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Check if business is currently open
     */
    public function isCurrentlyOpen(): bool
    {
        if ($this->is_closed) {
            return false;
        }

        $now = now();
        $currentDay = strtolower($now->format('l'));

        if ($currentDay !== $this->day) {
            return false;
        }

        $openTime = $this->open_time->format('H:i');
        $closeTime = $this->close_time->format('H:i');
        $currentTime = $now->format('H:i');

        return $currentTime >= $openTime && $currentTime <= $closeTime;
    }

    /**
     * Get next opening time
     */
    public function getNextOpeningTime()
    {
        if (!$this->is_closed) {
            $now = now();
            $currentDay = strtolower($now->format('l'));

            if ($currentDay === $this->day) {
                $currentTime = $now->format('H:i');
                $openTime = $this->open_time->format('H:i');

                if ($currentTime < $openTime) {
                    return $this->open_time;
                }
            }
        }

        return null;
    }

    /**
     * Get formatted hours
     */
    public function getFormattedHours(): string
    {
        if ($this->is_closed) {
            return 'Closed';
        }

        return sprintf(
            '%s - %s',
            $this->open_time->format('g:i A'),
            $this->close_time->format('g:i A')
        );
    }
} 