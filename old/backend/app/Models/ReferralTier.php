<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferralTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'referral_program_id',
        'name',
        'min_referrals',
        'max_referrals',
        'rewards',
        'benefits',
        'is_active'
    ];

    protected $casts = [
        'min_referrals' => 'integer',
        'max_referrals' => 'integer',
        'rewards' => 'array',
        'benefits' => 'array',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function program()
    {
        return $this->belongsTo(ReferralProgram::class, 'referral_program_id');
    }

    public function userTiers()
    {
        return $this->hasMany(UserReferralTier::class);
    }

    // Methods
    public function isActive()
    {
        return $this->is_active;
    }

    public function getRewards()
    {
        return $this->rewards ?? [];
    }

    public function getBenefits()
    {
        return $this->benefits ?? [];
    }

    public function isInRange($referralCount)
    {
        if ($referralCount < $this->min_referrals) {
            return false;
        }

        if ($this->max_referrals !== null && $referralCount > $this->max_referrals) {
            return false;
        }

        return true;
    }

    public function calculateReward($referralCount, $eventData = [])
    {
        $rewards = $this->getRewards();
        $totalReward = 0;

        foreach ($rewards as $reward) {
            switch ($reward['type']) {
                case 'fixed':
                    $totalReward += $reward['amount'];
                    break;

                case 'percentage':
                    if (isset($eventData['purchase_amount'])) {
                        $totalReward += $eventData['purchase_amount'] * ($reward['percentage'] / 100);
                    }
                    break;

                case 'per_referral':
                    $totalReward += $reward['amount'] * $referralCount;
                    break;
            }
        }

        return $totalReward;
    }

    public function getNextTier()
    {
        return $this->program->tiers()
            ->where('is_active', true)
            ->where('min_referrals', '>', $this->min_referrals)
            ->orderBy('min_referrals')
            ->first();
    }

    public function getPreviousTier()
    {
        return $this->program->tiers()
            ->where('is_active', true)
            ->where('min_referrals', '<', $this->min_referrals)
            ->orderBy('min_referrals', 'desc')
            ->first();
    }

    public function getReferralsNeededForNextTier($currentReferrals)
    {
        $nextTier = $this->getNextTier();
        if (!$nextTier) {
            return 0;
        }

        return max(0, $nextTier->min_referrals - $currentReferrals);
    }

    public function getProgressPercentage($currentReferrals)
    {
        if ($this->max_referrals === null) {
            return 100;
        }

        $range = $this->max_referrals - $this->min_referrals;
        if ($range <= 0) {
            return 100;
        }

        $progress = $currentReferrals - $this->min_referrals;
        return min(100, max(0, ($progress / $range) * 100));
    }
} 