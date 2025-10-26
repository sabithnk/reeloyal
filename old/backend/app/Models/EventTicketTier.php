<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventTicketTier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'price',
        'capacity',
        'available_from',
        'available_until',
        'is_active',
        'metadata'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'capacity' => 'integer',
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'is_active' => 'boolean',
        'metadata' => 'array'
    ];

    /**
     * Get the event that owns the ticket tier
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the registrations for this ticket tier
     */
    public function registrations()
    {
        return $this->hasMany(EventRegistration::class, 'ticket_tier_id');
    }

    /**
     * Scope a query to only include active ticket tiers
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include available ticket tiers
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('available_from')
                    ->orWhere('available_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('available_until')
                    ->orWhere('available_until', '>=', now());
            });
    }

    /**
     * Check if ticket tier is available
     */
    public function isAvailable(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->available_from && now()->lt($this->available_from)) {
            return false;
        }

        if ($this->available_until && now()->gt($this->available_until)) {
            return false;
        }

        return true;
    }

    /**
     * Check if ticket tier is sold out
     */
    public function isSoldOut(): bool
    {
        return $this->registrations()->count() >= $this->capacity;
    }

    /**
     * Get remaining capacity
     */
    public function getRemainingCapacity(): int
    {
        return max(0, $this->capacity - $this->registrations()->count());
    }

    /**
     * Get the formatted price
     */
    public function getFormattedPrice(): string
    {
        return number_format($this->price, 2);
    }

    /**
     * Check if ticket tier is free
     */
    public function isFree(): bool
    {
        return $this->price == 0;
    }
} 