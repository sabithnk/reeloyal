<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReferralProgram extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'rules',
        'is_active',
        'start_date',
        'end_date',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'rules' => 'array',
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime'
    ];

    // Relationships
    public function referralLinks()
    {
        return $this->hasMany(ReferralLink::class);
    }

    public function tiers()
    {
        return $this->hasMany(ReferralTier::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Methods
    public function isActive()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        if ($this->start_date && $now->lt($this->start_date)) {
            return false;
        }

        if ($this->end_date && $now->gt($this->end_date)) {
            return false;
        }

        return true;
    }

    public function getActiveRules()
    {
        return $this->rules ?? [];
    }

    public function validateReferral(User $referrer, User $referredUser)
    {
        // Check if referrer is active
        if (!$referrer->isActive()) {
            return false;
        }

        // Check if referred user is active
        if (!$referredUser->isActive()) {
            return false;
        }

        // Check if referrer is not referring themselves
        if ($referrer->id === $referredUser->id) {
            return false;
        }

        // Check if referred user already has a referrer
        if ($referredUser->referrer_id) {
            return false;
        }

        // Check if referrer has not reached maximum referrals
        $maxReferrals = $this->rules['max_referrals'] ?? null;
        if ($maxReferrals) {
            $referralCount = $this->referralLinks()
                ->where('user_id', $referrer->id)
                ->whereHas('events', function ($query) {
                    $query->where('event_type', 'conversion');
                })
                ->count();

            if ($referralCount >= $maxReferrals) {
                return false;
            }
        }

        return true;
    }

    public function calculateReward(User $referrer, User $referredUser, $eventData = [])
    {
        $currentTier = $this->getCurrentTier($referrer);
        if (!$currentTier) {
            return null;
        }

        $rewards = $currentTier->getRewards();
        if (empty($rewards)) {
            return null;
        }

        $rewardType = $rewards['type'] ?? 'points';
        $rewardAmount = $rewards['amount'] ?? 0;

        // Apply any multipliers or bonuses
        if (isset($rewards['multipliers'])) {
            foreach ($rewards['multipliers'] as $multiplier) {
                if ($this->checkMultiplierCondition($multiplier, $eventData)) {
                    $rewardAmount *= $multiplier['value'];
                }
            }
        }

        return [
            'type' => $rewardType,
            'amount' => $rewardAmount,
            'currency' => $rewards['currency'] ?? 'USD',
            'expiry_days' => $rewards['expiry_days'] ?? null
        ];
    }

    protected function checkMultiplierCondition($multiplier, $eventData)
    {
        if (!isset($multiplier['condition'])) {
            return true;
        }

        $condition = $multiplier['condition'];
        $value = $eventData[$condition['field']] ?? null;

        if ($value === null) {
            return false;
        }

        switch ($condition['operator']) {
            case 'equals':
                return $value == $condition['value'];
            case 'greater_than':
                return $value > $condition['value'];
            case 'less_than':
                return $value < $condition['value'];
            case 'in':
                return in_array($value, $condition['value']);
            default:
                return false;
        }
    }

    public function getActiveTiers()
    {
        return $this->tiers()
            ->where('is_active', true)
            ->orderBy('min_referrals', 'asc')
            ->get();
    }

    public function getCurrentTier(User $user)
    {
        $referralCount = $this->referralLinks()
            ->where('user_id', $user->id)
            ->whereHas('events', function ($query) {
                $query->where('event_type', 'conversion');
            })
            ->count();

        return $this->tiers()
            ->where('is_active', true)
            ->where('min_referrals', '<=', $referralCount)
            ->where(function ($query) use ($referralCount) {
                $query->where('max_referrals', '>=', $referralCount)
                    ->orWhereNull('max_referrals');
            })
            ->orderBy('min_referrals', 'desc')
            ->first();
    }
} 