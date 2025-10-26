<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Referral extends Model
{
    use SoftDeletes, HasFactory;

    protected $fillable = [
        'user_id',
        'referred_user_id',
        'code',
        'tree_type',
        'parent_id',
        'business_id',
        'level',
        'status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referredUser()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function parent()
    {
        return $this->belongsTo(Referral::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Referral::class, 'parent_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function rewards()
    {
        return $this->hasMany(ReferralReward::class);
    }

    public function disputes()
    {
        return $this->hasMany(ReferralDispute::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByTree($query, $treeId)
    {
        return $query->where('tree_id', $treeId);
    }

    public function scopeByReferrer($query, $referrerId)
    {
        return $query->where('referrer_id', $referrerId);
    }

    public function scopeByReferred($query, $referredId)
    {
        return $query->where('referred_id', $referredId);
    }

    // Methods
    public function activate()
    {
        $this->update(['status' => 'active']);
        
        // Calculate and distribute commissions
        $this->distributeCommissions();
    }

    public function deactivate()
    {
        $this->update(['status' => 'inactive']);
    }

    public function distributeCommissions()
    {
        if ($this->status !== 'active') {
            return;
        }

        $tree = $this->tree;
        if (!$tree) {
            return;
        }

        // Calculate commission for the current level
        $commission = $tree->calculateCommission($this->amount);
        
        // Create commission record
        $this->commissions()->create([
            'tree_id' => $tree->id,
            'amount' => $commission,
            'status' => 'pending',
            'type' => 'referral',
            'settings' => [
                'referral_id' => $this->id,
                'original_amount' => $this->amount,
                'commission_rate' => $tree->commission_rate
            ]
        ]);

        // Update total commission amount
        $this->update([
            'commission_amount' => $this->commission_amount + $commission
        ]);

        // Distribute to parent tree if exists
        if ($tree->parent) {
            $tree->parent->distributeCommission($this->amount);
        }
    }

    public function getReferralChain()
    {
        $chain = collect();
        $current = $this;

        while ($current) {
            $chain->push($current);
            $current = $current->tree->parent ? $current->tree->parent->referrals()
                ->where('referred_id', $current->referrer_id)
                ->first() : null;
        }

        return $chain;
    }

    public function validateReferral()
    {
        // Check for circular references
        $chain = $this->getReferralChain();
        if ($chain->contains('referred_id', $this->referrer_id)) {
            return false;
        }

        // Check for maximum depth
        if ($chain->count() > config('referral.max_depth', 10)) {
            return false;
        }

        // Check for duplicate referrals
        if (static::where('referred_id', $this->referred_id)
            ->where('tree_id', $this->tree_id)
            ->exists()) {
            return false;
        }

        return true;
    }
} 