<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserReferralTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'referral_tier_id',
        'total_referrals',
        'achieved_at',
        'expires_at'
    ];

    protected $casts = [
        'total_referrals' => 'integer',
        'achieved_at' => 'datetime',
        'expires_at' => 'datetime'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tier()
    {
        return $this->belongsTo(ReferralTier::class, 'referral_tier_id');
    }

    // Methods
    public function isActive()
    {
        if ($this->expires_at === null) {
            return true;
        }

        return now()->lt($this->expires_at);
    }

    public function getTimeRemaining()
    {
        if ($this->expires_at === null) {
            return null;
        }

        return now()->diffInSeconds($this->expires_at);
    }

    public function getDaysRemaining()
    {
        if ($this->expires_at === null) {
            return null;
        }

        return now()->diffInDays($this->expires_at);
    }

    public function getNextTier()
    {
        return $this->tier->getNextTier();
    }

    public function getPreviousTier()
    {
        return $this->tier->getPreviousTier();
    }

    public function getReferralsNeededForNextTier()
    {
        return $this->tier->getReferralsNeededForNextTier($this->total_referrals);
    }

    public function getProgressPercentage()
    {
        return $this->tier->getProgressPercentage($this->total_referrals);
    }

    public function getActiveBenefits()
    {
        if (!$this->isActive()) {
            return [];
        }

        return $this->tier->getBenefits();
    }

    public function getActiveRewards()
    {
        if (!$this->isActive()) {
            return [];
        }

        return $this->tier->getRewards();
    }

    public function calculateReward($eventData = [])
    {
        if (!$this->isActive()) {
            return 0;
        }

        return $this->tier->calculateReward($this->total_referrals, $eventData);
    }
} 