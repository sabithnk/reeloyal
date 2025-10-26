<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamificationReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'points_required',
        'description',
        'image_path',
        'valid_from',
        'valid_until',
        'is_unlimited',
        'stock_total',
        'stock_available',
        'redemption_limit',
        'status'
    ];

    protected $casts = [
        'points_required' => 'integer',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_unlimited' => 'boolean',
        'stock_total' => 'integer',
        'stock_available' => 'integer',
        'redemption_limit' => 'integer'
    ];

    public function redemptions(): HasMany
    {
        return $this->hasMany(GamificationRewardRedemption::class, 'reward_id');
    }

    public function getImageUrlAttribute()
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function isActive()
    {
        if ($this->status !== 'active') {
            return false;
        }

        $now = now();
        if ($this->valid_from && $now->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && $now->gt($this->valid_until)) {
            return false;
        }

        if (!$this->is_unlimited && $this->stock_available <= 0) {
            return false;
        }

        return true;
    }

    public function canBeRedeemedBy(User $user)
    {
        if (!$this->isActive()) {
            return false;
        }

        if ($this->redemption_limit) {
            $userRedemptions = $this->redemptions()
                ->where('user_id', $user->id)
                ->count();
            
            if ($userRedemptions >= $this->redemption_limit) {
                return false;
            }
        }

        return true;
    }

    public function decrementStock()
    {
        if (!$this->is_unlimited) {
            $this->decrement('stock_available');
        }
    }

    public function incrementStock()
    {
        if (!$this->is_unlimited) {
            $this->increment('stock_available');
        }
    }
} 