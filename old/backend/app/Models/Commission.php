<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Commission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tree_id',
        'referral_id',
        'amount',
        'status',
        'type',
        'paid_at',
        'settings'
    ];

    protected $casts = [
        'amount' => 'float',
        'paid_at' => 'datetime',
        'settings' => 'array'
    ];

    // Relationships
    public function tree()
    {
        return $this->belongsTo(ReferralTree::class, 'tree_id');
    }

    public function referral()
    {
        return $this->belongsTo(Referral::class, 'referral_id');
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByTree($query, $treeId)
    {
        return $query->where('tree_id', $treeId);
    }

    // Methods
    public function markAsPaid()
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now()
        ]);

        // Update wallet balance
        if ($this->wallet) {
            $this->wallet->increment('balance', $this->amount);
        }
    }

    public function markAsFailed()
    {
        $this->update(['status' => 'failed']);
    }

    public function process()
    {
        if ($this->status !== 'pending') {
            return;
        }

        try {
            // Validate commission
            if (!$this->validate()) {
                $this->markAsFailed();
                return;
            }

            // Process commission payment
            $this->processPayment();
        } catch (\Exception $e) {
            $this->markAsFailed();
            throw $e;
        }
    }

    public function validate()
    {
        // Check if commission is already paid
        if ($this->status === 'paid') {
            return false;
        }

        // Check if amount is valid
        if ($this->amount <= 0) {
            return false;
        }

        // Check if tree is active
        if (!$this->tree || !$this->tree->is_active) {
            return false;
        }

        // Check if referral is valid
        if ($this->referral && $this->referral->status !== 'active') {
            return false;
        }

        return true;
    }

    public function processPayment()
    {
        // Get or create wallet
        $wallet = $this->wallet ?? Wallet::create([
            'user_id' => $this->tree->business->user_id,
            'type' => 'commission',
            'balance' => 0
        ]);

        $this->wallet_id = $wallet->id;
        $this->save();

        // Mark as paid
        $this->markAsPaid();
    }

    public function getCommissionDetails()
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'status' => $this->status,
            'type' => $this->type,
            'paid_at' => $this->paid_at,
            'tree' => $this->tree ? [
                'id' => $this->tree->id,
                'name' => $this->tree->name,
                'type' => $this->tree->type
            ] : null,
            'referral' => $this->referral ? [
                'id' => $this->referral->id,
                'referrer' => $this->referral->referrer->name,
                'referred' => $this->referral->referred->name
            ] : null,
            'wallet' => $this->wallet ? [
                'id' => $this->wallet->id,
                'balance' => $this->wallet->balance
            ] : null
        ];
    }
} 