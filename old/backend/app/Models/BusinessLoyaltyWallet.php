<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessLoyaltyWallet extends Model
{
    protected $fillable = [
        'user_id',
        'business_id',
        'balance',
        'earned_total',
        'redeemed_total',
        'earning_rules',
        'redemption_rules',
        'last_activity_at'
    ];

    protected $casts = [
        'earning_rules' => 'array',
        'redemption_rules' => 'array',
        'last_activity_at' => 'datetime',
        'balance' => 'decimal:2',
        'earned_total' => 'decimal:2',
        'redeemed_total' => 'decimal:2'
    ];

    /**
     * Get the user that owns the wallet.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the business that owns the wallet.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Add points to the wallet.
     */
    public function addPoints(float $amount, string $reason): void
    {
        $this->balance += $amount;
        $this->earned_total += $amount;
        $this->last_activity_at = now();
        $this->save();

        // Create transaction record
        Transaction::create([
            'user_id' => $this->user_id,
            'business_id' => $this->business_id,
            'amount' => $amount,
            'type' => 'credit',
            'reason' => $reason,
            'wallet_type' => 'business_loyalty',
            'wallet_id' => $this->id
        ]);
    }

    /**
     * Deduct points from the wallet.
     */
    public function deductPoints(float $amount, string $reason): bool
    {
        if ($this->balance < $amount) {
            return false;
        }

        $this->balance -= $amount;
        $this->redeemed_total += $amount;
        $this->last_activity_at = now();
        $this->save();

        // Create transaction record
        Transaction::create([
            'user_id' => $this->user_id,
            'business_id' => $this->business_id,
            'amount' => $amount,
            'type' => 'debit',
            'reason' => $reason,
            'wallet_type' => 'business_loyalty',
            'wallet_id' => $this->id
        ]);

        return true;
    }

    /**
     * Check if the wallet has sufficient balance.
     */
    public function hasSufficientBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    /**
     * Get the wallet's transaction history.
     */
    public function transactions()
    {
        return Transaction::where('wallet_type', 'business_loyalty')
            ->where('wallet_id', $this->id)
            ->orderBy('created_at', 'desc');
    }
} 