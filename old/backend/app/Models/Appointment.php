<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'customer_id',
        'service_id',
        'staff_id',
        'start_time',
        'end_time',
        'status',
        'customer_notes',
        'business_notes',
        'payment_status',
        'payment_method',
        'payment_amount',
        'loyalty_points_redeemed',
        'cancellation_reason',
        'reschedule_reason',
        'no_show_reason',
        'external_calendar_event_id',
        'meta_data'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'loyalty_points_redeemed' => 'array',
        'meta_data' => 'array'
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_RESCHEDULED = 'rescheduled';
    const STATUS_NO_SHOW = 'no_show';

    // Payment status constants
    const PAYMENT_STATUS_PENDING = 'pending';
    const PAYMENT_STATUS_PAID = 'paid';
    const PAYMENT_STATUS_PENDING_P2P = 'pending_p2p';
    const PAYMENT_STATUS_REFUNDED = 'refunded';

    // Payment method constants
    const PAYMENT_METHOD_CREDIT_CARD = 'credit_card';
    const PAYMENT_METHOD_PAYPAL = 'paypal';
    const PAYMENT_METHOD_XENDIT = 'xendit';
    const PAYMENT_METHOD_LOYALTY_POINTS = 'loyalty_points';
    const PAYMENT_METHOD_P2P = 'p2p_direct';

    /**
     * Get the business that owns the appointment
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the customer who booked the appointment
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Get the service for this appointment
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Get the staff member assigned to this appointment
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * Get the review for this appointment
     */
    public function review()
    {
        return $this->hasOne(AppointmentReview::class);
    }

    /**
     * Scope a query to only include appointments of a given status
     */
    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include appointments of a given payment status
     */
    public function scopeOfPaymentStatus($query, $paymentStatus)
    {
        return $query->where('payment_status', $paymentStatus);
    }

    /**
     * Scope a query to only include appointments between two dates
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_time', [$startDate, $endDate]);
    }

    /**
     * Check if the appointment is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if the appointment is confirmed
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * Check if the appointment is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if the appointment is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Check if the appointment is rescheduled
     */
    public function isRescheduled(): bool
    {
        return $this->status === self::STATUS_RESCHEDULED;
    }

    /**
     * Check if the appointment is a no-show
     */
    public function isNoShow(): bool
    {
        return $this->status === self::STATUS_NO_SHOW;
    }

    /**
     * Check if the appointment payment is pending
     */
    public function isPaymentPending(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PENDING;
    }

    /**
     * Check if the appointment payment is pending P2P
     */
    public function isPaymentPendingP2P(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PENDING_P2P;
    }

    /**
     * Check if the appointment payment is paid
     */
    public function isPaymentPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    /**
     * Check if the appointment payment is refunded
     */
    public function isPaymentRefunded(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_REFUNDED;
    }
} 