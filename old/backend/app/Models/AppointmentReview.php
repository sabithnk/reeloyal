<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppointmentReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'appointment_id',
        'customer_id',
        'business_id',
        'staff_id',
        'service_id',
        'rating',
        'review',
        'is_verified',
        'meta_data'
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_verified' => 'boolean',
        'meta_data' => 'array'
    ];

    /**
     * Get the appointment that owns the review
     */
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Get the customer who wrote the review
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Get the business that received the review
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the staff member who received the review
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * Get the service that was reviewed
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Scope a query to only include verified reviews
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope a query to only include reviews with a minimum rating
     */
    public function scopeMinRating($query, $rating)
    {
        return $query->where('rating', '>=', $rating);
    }

    /**
     * Get the formatted rating
     */
    public function getFormattedRatingAttribute(): string
    {
        return number_format($this->rating, 1);
    }

    /**
     * Check if the review is verified
     */
    public function isVerified(): bool
    {
        return $this->is_verified;
    }

    /**
     * Mark the review as verified
     */
    public function markAsVerified(): void
    {
        $this->update(['is_verified' => true]);
    }
} 