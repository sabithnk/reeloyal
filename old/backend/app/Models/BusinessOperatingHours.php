<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessOperatingHours extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'day_of_week',
        'opening_time',
        'closing_time',
        'is_closed',
        'is_24_hours',
        'break_times'
    ];

    protected $casts = [
        'is_closed' => 'boolean',
        'is_24_hours' => 'boolean',
        'break_times' => 'array',
        'opening_time' => 'datetime',
        'closing_time' => 'datetime'
    ];

    // Days of week
    const MONDAY = 'monday';
    const TUESDAY = 'tuesday';
    const WEDNESDAY = 'wednesday';
    const THURSDAY = 'thursday';
    const FRIDAY = 'friday';
    const SATURDAY = 'saturday';
    const SUNDAY = 'sunday';

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // Scopes
    public function scopeOpen($query)
    {
        return $query->where('is_closed', false);
    }

    public function scopeClosed($query)
    {
        return $query->where('is_closed', true);
    }

    public function scope24Hours($query)
    {
        return $query->where('is_24_hours', true);
    }

    // Methods
    public function isOpen()
    {
        if ($this->is_closed) return false;
        if ($this->is_24_hours) return true;

        $now = now();
        $currentTime = $now->format('H:i:s');
        
        return $currentTime >= $this->opening_time && $currentTime <= $this->closing_time;
    }

    public function isOnBreak()
    {
        if (empty($this->break_times)) return false;

        $now = now();
        $currentTime = $now->format('H:i:s');

        foreach ($this->break_times as $break) {
            if ($currentTime >= $break['start'] && $currentTime <= $break['end']) {
                return true;
            }
        }

        return false;
    }

    public function getNextOpeningTime()
    {
        if ($this->is_24_hours) return now();
        if ($this->is_closed) return null;

        $now = now();
        $currentTime = $now->format('H:i:s');

        if ($currentTime < $this->opening_time) {
            return $now->setTimeFromTimeString($this->opening_time);
        }

        if ($currentTime > $this->closing_time) {
            return $now->addDay()->setTimeFromTimeString($this->opening_time);
        }

        return null;
    }

    public function getNextClosingTime()
    {
        if ($this->is_24_hours) return null;
        if ($this->is_closed) return null;

        $now = now();
        $currentTime = $now->format('H:i:s');

        if ($currentTime < $this->closing_time) {
            return $now->setTimeFromTimeString($this->closing_time);
        }

        return null;
    }
} 