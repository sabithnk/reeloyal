<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WalletTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'balance_after',
        'currency',
        'status',
        'reference_type',
        'reference_id',
        'related_wallet_id',
        'created_by',
        'updated_by',
        'description',
        'metadata',
        'reversed_at'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'metadata' => 'array',
        'reversed_at' => 'datetime'
    ];

    // Transaction Types
    const TYPE_CREDIT = 'credit';
    const TYPE_DEBIT = 'debit';
    const TYPE_TRANSFER_IN = 'transfer_in';
    const TYPE_TRANSFER_OUT = 'transfer_out';
    const TYPE_ADJUSTMENT = 'adjustment';
    const TYPE_PURCHASE = 'purchase';
    const TYPE_REFUND = 'refund';
    const TYPE_REFUND_ADJUSTMENT = 'refund_adjustment';
    const TYPE_REWARD = 'reward';
    const TYPE_COMMISSION = 'commission';
    const TYPE_TRANSFER = 'transfer';

    public static function getTypes(): array
    {
        return [
            self::TYPE_CREDIT,
            self::TYPE_DEBIT,
            self::TYPE_TRANSFER_IN,
            self::TYPE_TRANSFER_OUT,
            self::TYPE_ADJUSTMENT,
            self::TYPE_PURCHASE,
            self::TYPE_REFUND,
            self::TYPE_REFUND_ADJUSTMENT,
            self::TYPE_REWARD,
            self::TYPE_COMMISSION,
            self::TYPE_TRANSFER
        ];
    }

    // Transaction Statuses
    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_REVERSED = 'reversed';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_COMPLETED,
            self::STATUS_FAILED,
            self::STATUS_REVERSED
        ];
    }

    // Relationships
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function relatedWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'related_wallet_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeReversed($query)
    {
        return $query->where('status', 'reversed');
    }

    public function scopeCredits($query)
    {
        return $query->whereIn('type', ['credit', 'transfer_in']);
    }

    public function scopeDebits($query)
    {
        return $query->whereIn('type', ['debit', 'transfer_out']);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOfReference($query, $type, $id)
    {
        return $query->where('reference_type', $type)
                    ->where('reference_id', $id);
    }

    // Methods
    public function isCredit(): bool
    {
        return $this->type === self::TYPE_CREDIT;
    }

    public function isDebit(): bool
    {
        return $this->type === self::TYPE_DEBIT;
    }

    public function isTransfer(): bool
    {
        return in_array($this->type, [self::TYPE_TRANSFER_IN, self::TYPE_TRANSFER_OUT]);
    }

    public function isAdjustment(): bool
    {
        return $this->type === self::TYPE_ADJUSTMENT;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isReversed(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }

    public function canBeReversed(): bool
    {
        return $this->isCompleted() && !$this->isReversed();
    }

    public function reverse(): bool
    {
        if (!$this->canBeReversed()) {
            return false;
        }

        $this->status = self::STATUS_REVERSED;
        $this->reversed_at = now();
        $this->save();

        // Reverse the wallet balance
        $this->wallet->updateBalance(
            $this->amount,
            $this->isCredit() ? 'debit' : 'credit'
        );

        return true;
    }

    public function isReversible()
    {
        return $this->status === 'completed' && !$this->reversed_at;
    }

    public function markAsReversed()
    {
        $this->update([
            'status' => 'reversed',
            'reversed_at' => now()
        ]);
    }

    public function getFormattedAmount()
    {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function getFormattedBalanceAfter()
    {
        return number_format($this->balance_after, 2) . ' ' . $this->currency;
    }
} 