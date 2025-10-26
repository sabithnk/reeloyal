<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Badge extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_path',
        'criteria_type',
        'threshold',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    /**
     * Get the user badges for this badge.
     */
    public function userBadges(): HasMany
    {
        return $this->hasMany(UserBadge::class);
    }

    public function getEarnersCountAttribute(): int
    {
        return $this->userBadges()->count();
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Check if a user has earned this badge.
     */
    public function hasUserEarned(User $user): bool
    {
        return $this->userBadges()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Award this badge to a user.
     */
    public function awardToUser(User $user): UserBadge
    {
        return $this->userBadges()->create([
            'user_id' => $user->id,
            'awarded_at' => now(),
        ]);
    }

    /**
     * Check if a user meets the criteria for this badge.
     */
    public function isEligible(User $user): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $criteria = $this->criteria;
        $type = $criteria['type'] ?? 'points';

        switch ($type) {
            case 'points':
                return $user->points >= $this->points_required;
            
            case 'tasks_completed':
                $requiredTasks = $criteria['value'] ?? 0;
                return $user->userTasks()->where('is_completed', true)->count() >= $requiredTasks;
            
            case 'purchase_amount':
                $requiredAmount = $criteria['value'] ?? 0;
                return $user->orders()->where('status', 'completed')->sum('total') >= $requiredAmount;
            
            default:
                return false;
        }
    }

    public function awardTo(User $user): ?UserBadge
    {
        if (!$this->isEligible($user)) {
            return null;
        }

        // Check if user already has this badge
        if ($user->userBadges()->where('badge_id', $this->id)->exists()) {
            return null;
        }

        return $user->userBadges()->create([
            'badge_id' => $this->id,
            'awarded_at' => now(),
        ]);
    }

    /**
     * Check if a specific criterion is met.
     */
    protected function checkCriterion(array $criterion, User $user): bool
    {
        $type = $criterion['type'] ?? null;
        $value = $criterion['value'] ?? null;
        $operator = $criterion['operator'] ?? 'equals';

        if (!$type || !$value) {
            return false;
        }

        $userValue = match ($type) {
            'completed_tasks' => $user->completedTasks()->count(),
            'referrals' => $user->referrals()->count(),
            'points_earned' => $user->points,
            'days_active' => $user->daysActive(),
            default => 0,
        };

        return match ($operator) {
            'equals' => $userValue === $value,
            'greater_than' => $userValue > $value,
            'less_than' => $userValue < $value,
            'greater_than_or_equal' => $userValue >= $value,
            'less_than_or_equal' => $userValue <= $value,
            default => false,
        };
    }
} 