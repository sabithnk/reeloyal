<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'name',
        'description',
        'duration',
        'price',
        'currency',
        'category',
        'is_active',
        'requires_staff',
        'max_capacity',
        'buffer_time',
        'cancellation_policy',
        'meta_data'
    ];

    protected $casts = [
        'duration' => 'integer',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'requires_staff' => 'boolean',
        'max_capacity' => 'integer',
        'buffer_time' => 'integer',
        'meta_data' => 'array'
    ];

    /**
     * Get the business that owns the service
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the staff members who can provide this service
     */
    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'staff_services')
            ->withPivot(['is_primary'])
            ->withTimestamps();
    }

    /**
     * Get the appointments for this service
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Scope a query to only include active services
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include services of a given category
     */
    public function scopeOfCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope a query to only include services that require staff
     */
    public function scopeRequiresStaff($query)
    {
        return $query->where('requires_staff', true);
    }

    /**
     * Get the formatted price with currency
     */
    public function getFormattedPriceAttribute(): string
    {
        return $this->currency . ' ' . number_format($this->price, 2);
    }

    /**
     * Get the formatted duration
     */
    public function getFormattedDurationAttribute(): string
    {
        $hours = floor($this->duration / 60);
        $minutes = $this->duration % 60;

        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }

        return $minutes . 'm';
    }

    /**
     * Check if the service is active
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Check if the service requires staff
     */
    public function requiresStaffAssignment(): bool
    {
        return $this->requires_staff;
    }
} 