<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutRequest extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'amount',
        'currency',
        'status',
        'payment_method',
        'payment_details',
        'processed_by',
        'processed_at',
        'rejection_reason',
        'notes'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_details' => 'array',
        'processed_at' => 'datetime'
    ];

    // Payout Statuses
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PROCESSED = 'processed';
    const STATUS_FAILED = 'failed';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_PROCESSED,
            self::STATUS_FAILED
        ];
    }

    // Payment Methods
    const PAYMENT_METHOD_BANK = 'bank';
    const PAYMENT_METHOD_PAYPAL = 'paypal';
    const PAYMENT_METHOD_STRIPE = 'stripe';
    const PAYMENT_METHOD_CRYPTO = 'crypto';

    public static function getPaymentMethods(): array
    {
        return [
            self::PAYMENT_METHOD_BANK,
            self::PAYMENT_METHOD_PAYPAL,
            self::PAYMENT_METHOD_STRIPE,
            self::PAYMENT_METHOD_CRYPTO
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Scopes
    public function scopeOfStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeOfPaymentMethod($query, string $method)
    {
        return $query->where('payment_method', $method);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeProcessed($query)
    {
        return $query->where('status', self::STATUS_PROCESSED);
    }

    // Methods
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isProcessed(): bool
    {
        return $this->status === self::STATUS_PROCESSED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function canBeProcessed(): bool
    {
        return $this->isApproved() && !$this->isProcessed() && !$this->isFailed();
    }

    public function approve(User $processor, ?string $notes = null): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->status = self::STATUS_APPROVED;
        $this->processed_by = $processor->id;
        $this->processed_at = now();
        $this->notes = $notes;
        $this->save();

        return true;
    }

    public function reject(User $processor, string $reason, ?string $notes = null): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->status = self::STATUS_REJECTED;
        $this->processed_by = $processor->id;
        $this->processed_at = now();
        $this->rejection_reason = $reason;
        $this->notes = $notes;
        $this->save();

        // Refund the amount back to the wallet
        $this->wallet->updateBalance($this->amount, 'credit');

        return true;
    }

    public function process(User $processor, ?string $notes = null): bool
    {
        if (!$this->canBeProcessed()) {
            return false;
        }

        $this->status = self::STATUS_PROCESSED;
        $this->processed_by = $processor->id;
        $this->processed_at = now();
        $this->notes = $notes;
        $this->save();

        return true;
    }

    public function fail(User $processor, string $reason, ?string $notes = null): bool
    {
        if (!$this->canBeProcessed()) {
            return false;
        }

        $this->status = self::STATUS_FAILED;
        $this->processed_by = $processor->id;
        $this->processed_at = now();
        $this->rejection_reason = $reason;
        $this->notes = $notes;
        $this->save();

        // Refund the amount back to the wallet
        $this->wallet->updateBalance($this->amount, 'credit');

        return true;
    }
} 