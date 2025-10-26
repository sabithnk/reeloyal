<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventRegistration extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'event_id',
        'user_id',
        'ticket_tier_id',
        'status',
        'payment_status',
        'payment_method',
        'payment_id',
        'amount_paid',
        'loyalty_points_redeemed',
        'check_in_time',
        'check_in_by_user_id',
        'cancelled_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'refund_status',
        'refund_amount',
        'refunded_at',
        'refunded_by_user_id',
        'metadata'
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'loyalty_points_redeemed' => 'integer',
        'check_in_time' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
        'refund_amount' => 'decimal:2',
        'metadata' => 'array'
    ];

    // Status
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_ATTENDED = 'attended';
    const STATUS_NO_SHOW = 'no_show';

    // Payment Status
    const PAYMENT_STATUS_PENDING = 'pending';
    const PAYMENT_STATUS_PAID = 'paid';
    const PAYMENT_STATUS_FAILED = 'failed';
    const PAYMENT_STATUS_REFUNDED = 'refunded';

    // Refund Status
    const REFUND_STATUS_NONE = 'none';
    const REFUND_STATUS_PENDING = 'pending';
    const REFUND_STATUS_PROCESSED = 'processed';
    const REFUND_STATUS_FAILED = 'failed';

    /**
     * Get the event that owns the registration
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the user that owns the registration
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the ticket tier that owns the registration
     */
    public function ticketTier()
    {
        return $this->belongsTo(EventTicketTier::class, 'ticket_tier_id');
    }

    /**
     * Get the user that checked in the registration
     */
    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'check_in_by_user_id');
    }

    /**
     * Get the user that cancelled the registration
     */
    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    /**
     * Get the user that processed the refund
     */
    public function refundedBy()
    {
        return $this->belongsTo(User::class, 'refunded_by_user_id');
    }

    /**
     * Get the attendance record for this registration
     */
    public function attendance()
    {
        return $this->hasOne(EventAttendance::class);
    }

    /**
     * Scope a query to only include confirmed registrations
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    /**
     * Scope a query to only include paid registrations
     */
    public function scopePaid($query)
    {
        return $query->where('payment_status', self::PAYMENT_STATUS_PAID);
    }

    /**
     * Scope a query to only include attended registrations
     */
    public function scopeAttended($query)
    {
        return $query->where('status', self::STATUS_ATTENDED);
    }

    /**
     * Check if registration is confirmed
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * Check if registration is paid
     */
    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    /**
     * Check if registration is attended
     */
    public function isAttended(): bool
    {
        return $this->status === self::STATUS_ATTENDED;
    }

    /**
     * Check if registration is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Check if registration can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return $this->isConfirmed() && !$this->isAttended() && !$this->isCancelled();
    }

    /**
     * Check if registration can be refunded
     */
    public function canBeRefunded(): bool
    {
        return $this->isPaid() && 
               $this->isCancelled() && 
               $this->refund_status === self::REFUND_STATUS_NONE;
    }

    /**
     * Get the status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_ATTENDED => 'Attended',
            self::STATUS_NO_SHOW => 'No Show',
            default => ucfirst($this->status)
        };
    }

    /**
     * Get the payment status label
     */
    public function getPaymentStatusLabel(): string
    {
        return match($this->payment_status) {
            self::PAYMENT_STATUS_PENDING => 'Pending',
            self::PAYMENT_STATUS_PAID => 'Paid',
            self::PAYMENT_STATUS_FAILED => 'Failed',
            self::PAYMENT_STATUS_REFUNDED => 'Refunded',
            default => ucfirst($this->payment_status)
        };
    }

    /**
     * Get the refund status label
     */
    public function getRefundStatusLabel(): string
    {
        return match($this->refund_status) {
            self::REFUND_STATUS_NONE => 'None',
            self::REFUND_STATUS_PENDING => 'Pending',
            self::REFUND_STATUS_PROCESSED => 'Processed',
            self::REFUND_STATUS_FAILED => 'Failed',
            default => ucfirst($this->refund_status)
        };
    }

    /**
     * Get the formatted amount paid
     */
    public function getFormattedAmountPaid(): string
    {
        return number_format($this->amount_paid, 2);
    }

    /**
     * Get the formatted refund amount
     */
    public function getFormattedRefundAmount(): string
    {
        return number_format($this->refund_amount, 2);
    }
} 