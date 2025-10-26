<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Wallet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'wallet_type_id',
        'business_id',
        'balance',
        'currency',
        'status',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function walletType()
    {
        return $this->belongsTo(WalletType::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeBusinessWallets($query)
    {
        return $query->where('type', 'business');
    }

    public function scopeUniversalWallets($query)
    {
        return $query->where('type', 'universal');
    }

    public function scopeReferralWallets($query)
    {
        return $query->where('type', 'referral');
    }

    public function scopeClubWallets($query)
    {
        return $query->where('type', 'club');
    }

    public function scopePayoutWallets($query)
    {
        return $query->where('type', 'payout');
    }

    public function scopeCompanyWallets($query)
    {
        return $query->where('type', 'company');
    }

    // Methods
    public function credit($amount, $description = null, $referenceType = null, $referenceId = null)
    {
        return $this->transactions()->create([
            'type' => 'credit',
            'amount' => $amount,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'completed'
        ]);
    }

    public function debit($amount, $description = null, $referenceType = null, $referenceId = null)
    {
        if ($this->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        return $this->transactions()->create([
            'type' => 'debit',
            'amount' => $amount,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status' => 'completed'
        ]);
    }
} 