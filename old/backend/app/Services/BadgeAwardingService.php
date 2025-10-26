<?php

namespace App\Services;

use App\Models\User;
use App\Models\Badge;
use App\Models\UserBadge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use App\Notifications\BadgeEarned;

class BadgeAwardingService
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Check and award badges for a specific activity
     */
    public function checkAndAwardBadges(User $user, string $activityType, $activityData = [])
    {
        try {
            $badges = Badge::where('type', $activityType)
                ->where('is_active', true)
                ->get();

            foreach ($badges as $badge) {
                if ($this->meetsBadgeCriteria($user, $badge, $activityData)) {
                    // Check if user already has this badge
                    if (!$user->badges()->where('badge_id', $badge->id)->exists()) {
                        // Create user badge
                        $userBadge = UserBadge::create([
                            'user_id' => $user->id,
                            'badge_id' => $badge->id,
                            'awarded_at' => now()
                        ]);

                        // Send notification
                        $user->notify(new BadgeEarned($badge));

                        Log::info('Badge awarded', [
                            'user_id' => $user->id,
                            'badge_id' => $badge->id
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to check and award badges', [
                'user_id' => $user->id,
                'activity_type' => $activityType,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if user meets badge criteria
     */
    protected function meetsBadgeCriteria(User $user, Badge $badge, $activityData)
    {
        try {
            $criteria = $badge->criteria;
            
            switch ($badge->type) {
                case 'verification':
                    return $this->checkVerificationCriteria($user, $criteria, $activityData);
                
                case 'transaction':
                    return $this->checkTransactionCriteria($user, $criteria, $activityData);
                
                case 'invitation':
                    return $this->checkInvitationCriteria($user, $criteria, $activityData);
                
                default:
                    return false;
            }
        } catch (\Exception $e) {
            Log::error('Failed to check badge criteria', [
                'user_id' => $user->id,
                'badge_id' => $badge->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Check verification-related badge criteria
     */
    protected function checkVerificationCriteria(User $user, $criteria, $activityData)
    {
        if ($activityData['type'] === 'basic' && $criteria['type'] === 'basic_verification') {
            return true;
        }

        if ($activityData['type'] === 'full' && $criteria['type'] === 'full_verification') {
            return true;
        }

        return false;
    }

    /**
     * Check transaction-related badge criteria
     */
    protected function checkTransactionCriteria(User $user, $criteria, $activityData)
    {
        $totalTransactions = $user->transactions()
            ->where('status', 'completed')
            ->count();

        $totalSpent = $user->transactions()
            ->where('status', 'completed')
            ->sum('amount');

        if (isset($criteria['min_transactions']) && $totalTransactions < $criteria['min_transactions']) {
            return false;
        }

        if (isset($criteria['min_spent']) && $totalSpent < $criteria['min_spent']) {
            return false;
        }

        return true;
    }

    /**
     * Check invitation-related badge criteria
     */
    protected function checkInvitationCriteria(User $user, $criteria, $activityData)
    {
        $totalInvites = $user->invitedFriends()
            ->where('is_verified', true)
            ->count();

        if (isset($criteria['min_invites']) && $totalInvites < $criteria['min_invites']) {
            return false;
        }

        return true;
    }

    /**
     * Get user's badges
     */
    public function getUserBadges(User $user)
    {
        try {
            $badges = $user->badges()
                ->with('badge')
                ->get()
                ->map(function ($userBadge) {
                    $badge = $userBadge->badge;
                    $nextTier = $badge->getNextTier();
                    
                    return [
                        'id' => $badge->id,
                        'name' => $badge->name,
                        'description' => $badge->description,
                        'image_url' => $badge->image_url,
                        'type' => $badge->type,
                        'tier' => $badge->tier,
                        'awarded_at' => $userBadge->awarded_at,
                        'next_tier' => $nextTier ? [
                            'id' => $nextTier->id,
                            'name' => $nextTier->name,
                            'description' => $nextTier->description,
                            'image_url' => $nextTier->image_url,
                            'tier' => $nextTier->tier
                        ] : null,
                        'progress_to_next_tier' => $userBadge->getProgressToNextTier()
                    ];
                });

            return $badges;
        } catch (\Exception $e) {
            Log::error('Failed to get user badges', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get badge configuration
     */
    public function getBadgeConfiguration()
    {
        try {
            $badges = Badge::active()->get();
            $config = [];

            foreach ($badges as $badge) {
                $nextTier = $badge->getNextTier();
                
                $config[] = [
                    'id' => $badge->id,
                    'name' => $badge->name,
                    'description' => $badge->description,
                    'image_url' => $badge->image_url,
                    'type' => $badge->type,
                    'criteria' => $badge->criteria,
                    'tier' => $badge->tier,
                    'next_tier_badge_id' => $badge->next_tier_badge_id,
                    'order' => $badge->order,
                    'next_tier' => $nextTier ? [
                        'id' => $nextTier->id,
                        'name' => $nextTier->name,
                        'description' => $nextTier->description,
                        'image_url' => $nextTier->image_url,
                        'tier' => $nextTier->tier
                    ] : null
                ];
            }

            return $config;
        } catch (\Exception $e) {
            Log::error('Failed to get badge configuration', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create new badge
     */
    public function createBadge($data)
    {
        try {
            DB::beginTransaction();

            $badge = Badge::create($data);

            DB::commit();
            return $badge;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create badge', [
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update badge configuration
     */
    public function updateBadgeConfiguration($badgeId, $data)
    {
        try {
            DB::beginTransaction();

            $badge = Badge::findOrFail($badgeId);
            $badge->update($data);

            DB::commit();
            return $badge;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update badge configuration', [
                'badge_id' => $badgeId,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Deactivate badge
     */
    public function deactivateBadge($badgeId)
    {
        try {
            DB::beginTransaction();

            $badge = Badge::findOrFail($badgeId);
            $badge->is_active = false;
            $badge->save();

            DB::commit();
            return $badge;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to deactivate badge', [
                'badge_id' => $badgeId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Manually award badge to user
     */
    public function manuallyAwardBadge(User $user, $badgeId, $justification)
    {
        try {
            DB::beginTransaction();

            $badge = Badge::findOrFail($badgeId);

            // Check if user already has this badge
            if ($user->badges()->where('badge_id', $badgeId)->exists()) {
                throw new \Exception('User already has this badge');
            }

            // Create user badge
            $userBadge = UserBadge::create([
                'user_id' => $user->id,
                'badge_id' => $badgeId,
                'awarded_at' => now(),
                'metadata' => [
                    'awarded_by' => auth()->id(),
                    'justification' => $justification
                ]
            ]);

            // Dispatch badge earned event
            Event::dispatch('badge.earned', [$user, $badge]);

            DB::commit();
            return $userBadge;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to manually award badge', [
                'user' => $user,
                'badge_id' => $badgeId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Revoke badge from user
     */
    public function revokeBadge(User $user, $badgeId, $justification)
    {
        try {
            DB::beginTransaction();

            $userBadge = UserBadge::where('user_id', $user->id)
                ->where('badge_id', $badgeId)
                ->firstOrFail();

            // Log revocation
            Log::info('Badge revoked', [
                'user_id' => $user->id,
                'badge_id' => $badgeId,
                'revoked_by' => auth()->id(),
                'justification' => $justification
            ]);

            $userBadge->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to revoke badge', [
                'user' => $user,
                'badge_id' => $badgeId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 