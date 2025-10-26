<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PaymentRefund extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'transaction_id',
        'refund_id',
        'amount',
        'reason',
        'refund_details',
        'gateway_response',
        'refunded_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'refund_details' => 'array',
        'gateway_response' => 'array',
        'refunded_at' => 'datetime',
    ];

    /**
     * Get the transaction that owns the refund.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'transaction_id');
    }

    /**
     * Scope a query to only include recent refunds.
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('refunded_at', 'desc');
    }

    /**
     * Get the refund reason.
     */
    public function getReason()
    {
        return $this->reason ?? 'No reason provided';
    }

    /**
     * Get the gateway response.
     */
    public function getGatewayResponse()
    {
        return $this->gateway_response ?? [];
    }

    /**
     * Get the refund details.
     */
    public function getRefundDetails()
    {
        return $this->refund_details ?? [];
    }
} 