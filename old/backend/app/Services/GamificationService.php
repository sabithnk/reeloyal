<?php

namespace App\Services;

use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use App\Models\UserTask;
use App\Models\UserBadge;
use App\Notifications\BadgeEarned;
use App\Notifications\LuckyDrawWon;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Models\GamificationTask;
use App\Models\GamificationBadge;
use App\Models\GamificationActivity;
use App\Models\GamificationLevel;
use App\Models\Business;
use App\Models\VerificationTask;
use App\Models\UserTaskProgress;
use App\Models\Leaderboard;
use App\Models\LeaderboardEntry;
use App\Services\WalletService;
use Illuminate\Support\Facades\Event;
use App\Models\Wallet;
use App\Models\GamificationReward;
use App\Models\GamificationTransaction;
use App\Services\WalletOperationService;
use Exception;
use App\Models\WalletTransaction;

class GamificationService
{
    protected $activityService;
    protected $walletService;
    protected $walletOperationService;

    public function __construct(GamificationActivityService $activityService, WalletService $walletService, WalletOperationService $walletOperationService)
    {
        $this->activityService = $activityService;
        $this->walletService = $walletService;
        $this->walletOperationService = $walletOperationService;
    }

    /**
     * Get active tasks for a user.
     */
    public function getActiveTasks(User $user): Collection
    {
        return Task::where('is_active', true)
            ->where('start_date', '<=', Carbon::now())
            ->where('end_date', '>=', Carbon::now())
            ->get();
    }

    /**
     * Update task progress for a user.
     */
    public function updateTaskProgress(User $user, Task $task, int $progress): bool
    {
        try {
            DB::beginTransaction();

            $userTask = UserTask::firstOrNew([
                'user_id' => $user->id,
                'task_id' => $task->id
            ]);

            $userTask->progress = $progress;
            
            if ($progress >= $task->target_value) {
                $userTask->is_completed = true;
                $userTask->completed_at = Carbon::now();
                
                // Award points
                $this->awardPoints($user, $task->points);
                
                // Check for badge achievements
                $this->checkBadgeAchievements($user);
            }
            
            $userTask->save();
            
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update task progress: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user dashboard data.
     */
    public function getUserDashboard(User $user): array
    {
        $completedTasks = UserTask::where('user_id', $user->id)
            ->where('is_completed', true)
            ->with('task')
            ->get();

        $totalPoints = $completedTasks->sum('task.points');
        $badges = $user->badges()->with('badge')->get();
        $activeTasks = $this->getActiveTasks($user);
        $activeLuckyDraws = $this->getActiveLuckyDraws($user);

        return [
            'total_points' => $totalPoints,
            'badges' => $badges,
            'active_tasks' => $activeTasks,
            'active_lucky_draws' => $activeLuckyDraws,
            'completed_tasks' => $completedTasks
        ];
    }

    /**
     * Check and award badges based on user achievements.
     */
    public function checkBadgeAchievements(User $user): void
    {
        $badges = Badge::where('is_active', true)->get();
        
        foreach ($badges as $badge) {
            if (!$this->hasBadge($user, $badge)) {
                if ($this->meetsBadgeCriteria($user, $badge)) {
                    $this->awardBadge($user, $badge);
                }
            }
        }
    }

    /**
     * Check if a user has earned a badge.
     */
    protected function hasBadge(User $user, Badge $badge): bool
    {
        return UserBadge::where('user_id', $user->id)
            ->where('badge_id', $badge->id)
            ->exists();
    }

    /**
     * Award a badge to a user.
     */
    protected function awardBadge(User $user, Badge $badge): void
    {
        try {
            DB::beginTransaction();
            
            UserBadge::create([
                'user_id' => $user->id,
                'badge_id' => $badge->id,
                'earned_at' => Carbon::now()
            ]);
            
            // Notify user about the new badge
            $this->notifyBadgeEarned($user, $badge);
            
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to award badge: ' . $e->getMessage());
        }
    }

    /**
     * Get active lucky draws for a user.
     */
    public function getActiveLuckyDraws(User $user): Collection
    {
        return LuckyDraw::where('is_active', true)
            ->where('start_date', '<=', Carbon::now())
            ->where('end_date', '>=', Carbon::now())
            ->whereDoesntHave('tickets', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('is_winner', true);
            })
            ->get();
    }

    /**
     * Purchase a lucky draw ticket for a user.
     */
    public function purchaseLuckyDrawTicket(User $user, LuckyDraw $luckyDraw): bool
    {
        try {
            DB::beginTransaction();
            
            // Check if user has enough points
            if ($user->points < $luckyDraw->ticket_price) {
                throw new \Exception('Insufficient points');
            }
            
            // Check if lucky draw is still active
            if (!$luckyDraw->is_active || Carbon::now() > $luckyDraw->end_date) {
                throw new \Exception('Lucky draw is no longer active');
            }
            
            // Check if maximum tickets reached
            $ticketsCount = $luckyDraw->tickets()->count();
            if ($ticketsCount >= $luckyDraw->max_tickets) {
                throw new \Exception('Maximum tickets reached');
            }
            
            // Deduct points
            $user->decrement('points', $luckyDraw->ticket_price);
            
            // Create ticket
            LuckyDrawTicket::create([
                'user_id' => $user->id,
                'lucky_draw_id' => $luckyDraw->id,
                'purchased_at' => Carbon::now()
            ]);
            
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to purchase lucky draw ticket: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Notify a user about winning a lucky draw.
     */
    public function notifyLuckyDrawWinner(User $user, LuckyDraw $luckyDraw): void
    {
        // TODO: Implement notification logic
        // This could be an email, in-app notification, or SMS
    }

    /**
     * Notify a user about earning a badge.
     */
    protected function notifyBadgeEarned(User $user, Badge $badge): void
    {
        // TODO: Implement notification logic
        // This could be an email, in-app notification, or SMS
    }

    protected function meetsBadgeCriteria(User $user, Badge $badge)
    {
        switch ($badge->criteria_type) {
            case 'tasks':
                return $this->checkTaskCriteria($user, $badge);
            case 'points':
                return $this->checkPointsCriteria($user, $badge);
            case 'referrals':
                return $this->checkReferralCriteria($user, $badge);
            default:
                return false;
        }
    }

    protected function checkTaskCriteria(User $user, Badge $badge)
    {
        $completedTasks = UserTask::where('user_id', $user->id)
            ->where('is_completed', true)
            ->count();

        return $completedTasks >= $badge->threshold;
    }

    protected function checkPointsCriteria(User $user, Badge $badge)
    {
        return $user->points >= $badge->threshold;
    }

    protected function checkReferralCriteria(User $user, Badge $badge)
    {
        $referrals = $user->referrals()->count();
        return $referrals >= $badge->threshold;
    }

    protected function awardPoints(User $user, int $points)
    {
        $user->increment('points', $points);
    }

    /**
     * Record a gamification activity
     */
    public function recordActivity(int $userId, string $activityType, array $metadata = []): void
    {
        try {
            DB::beginTransaction();

            // Record the activity
            $activity = GamificationActivity::create([
                'user_id' => $userId,
                'activity_type' => $activityType,
                'metadata' => $metadata,
            ]);

            // Check for task completion
            $this->checkTaskCompletion($userId, $activityType, $metadata);

            // Check for level progression
            $this->checkLevelProgression($userId);

            // Check for badge eligibility
            $this->checkBadgeEligibility($userId, $activityType, $metadata);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error recording gamification activity: ' . $e->getMessage());
        }
    }

    /**
     * Check if an activity completes any tasks
     */
    private function checkTaskCompletion(int $userId, string $activityType, array $metadata): void
    {
        $tasks = GamificationTask::where('status', 'active')
            ->where('activity_type', $activityType)
            ->whereDoesntHave('completions', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->get();

        foreach ($tasks as $task) {
            if ($this->isTaskCompleted($task, $metadata)) {
                $this->completeTask($userId, $task);
            }
        }
    }

    /**
     * Check if a task is completed based on its criteria
     */
    private function isTaskCompleted(GamificationTask $task, array $metadata): bool
    {
        $criteria = $task->completion_criteria;

        switch ($task->criteria_type) {
            case 'count':
                $activityCount = GamificationActivity::where('user_id', $metadata['user_id'])
                    ->where('activity_type', $task->activity_type)
                    ->count();
                return $activityCount >= $criteria['required_count'];

            case 'amount':
                return isset($metadata['amount']) && $metadata['amount'] >= $criteria['required_amount'];

            case 'streak':
                $streak = $this->calculateStreak($metadata['user_id'], $task->activity_type);
                return $streak >= $criteria['required_streak'];

            default:
                return false;
        }
    }

    /**
     * Complete a task for a user
     */
    private function completeTask(int $userId, GamificationTask $task): void
    {
        $task->completions()->create([
            'user_id' => $userId,
            'completed_at' => now(),
        ]);

        // Award points if specified
        if ($task->points_reward > 0) {
            // TODO: Implement points reward logic
        }

        // Award badge if specified
        if ($task->badge_id) {
            $this->awardBadge($userId, $task->badge_id);
        }
    }

    /**
     * Check and update user level progression
     */
    private function checkLevelProgression(int $userId): void
    {
        $user = User::find($userId);
        $currentLevel = $user->gamification_level;
        $totalPoints = $this->calculateTotalPoints($userId);

        $nextLevel = GamificationLevel::where('points_required', '>', $totalPoints)
            ->orderBy('points_required')
            ->first();

        if ($nextLevel && $nextLevel->level > $currentLevel) {
            $user->update([
                'gamification_level' => $nextLevel->level,
                'level_up_at' => now(),
            ]);

            // TODO: Trigger level up notification
        }
    }

    /**
     * Check if user is eligible for any badges
     */
    private function checkBadgeEligibility(int $userId, string $activityType, array $metadata): void
    {
        $badges = GamificationBadge::where('status', 'active')
            ->where('activity_type', $activityType)
            ->whereDoesntHave('awards', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->get();

        foreach ($badges as $badge) {
            if ($this->isBadgeEligible($userId, $badge, $metadata)) {
                $this->awardBadge($userId, $badge->id);
            }
        }
    }

    /**
     * Check if a user is eligible for a badge
     */
    private function isBadgeEligible(int $userId, GamificationBadge $badge, array $metadata): bool
    {
        $criteria = $badge->award_criteria;

        switch ($badge->criteria_type) {
            case 'count':
                $activityCount = GamificationActivity::where('user_id', $userId)
                    ->where('activity_type', $badge->activity_type)
                    ->count();
                return $activityCount >= $criteria['required_count'];

            case 'streak':
                $streak = $this->calculateStreak($userId, $badge->activity_type);
                return $streak >= $criteria['required_streak'];

            case 'level':
                $user = User::find($userId);
                return $user->gamification_level >= $criteria['required_level'];

            default:
                return false;
        }
    }

    /**
     * Calculate user's streak for a specific activity type
     */
    private function calculateStreak(int $userId, string $activityType): int
    {
        $activities = GamificationActivity::where('user_id', $userId)
            ->where('activity_type', $activityType)
            ->orderBy('created_at', 'desc')
            ->get();

        $streak = 0;
        $lastDate = null;

        foreach ($activities as $activity) {
            $activityDate = $activity->created_at->format('Y-m-d');

            if ($lastDate === null) {
                $streak = 1;
                $lastDate = $activityDate;
                continue;
            }

            $daysDiff = Carbon::parse($lastDate)->diffInDays($activityDate);

            if ($daysDiff === 1) {
                $streak++;
                $lastDate = $activityDate;
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Calculate total points for a user
     */
    private function calculateTotalPoints(int $userId): int
    {
        return GamificationActivity::where('user_id', $userId)
            ->whereHas('task', function ($query) {
                $query->where('points_reward', '>', 0);
            })
            ->sum('points_earned');
    }

    /**
     * Initialize verification tasks for a new user
     */
    public function initializeUserTasks(User $user)
    {
        try {
            DB::beginTransaction();

            $tasks = VerificationTask::active()->get();
            
            foreach ($tasks as $task) {
                UserTaskProgress::create([
                    'user_id' => $user->id,
                    'verification_task_id' => $task->id,
                    'progress_current' => 0,
                    'progress_target' => $task->getProgressTarget(),
                    'is_completed' => false
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to initialize user tasks', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process a new friend invitation
     */
    public function processFriendInvitation(User $user, User $invitedFriend)
    {
        try {
            DB::beginTransaction();

            // Get the invite friends task
            $task = VerificationTask::where('type', VerificationTask::TYPE_INVITE_FRIENDS)
                ->active()
                ->first();

            if (!$task) {
                return;
            }

            // Get user's progress for this task
            $progress = UserTaskProgress::where('user_id', $user->id)
                ->where('verification_task_id', $task->id)
                ->first();

            if (!$progress || $progress->is_completed) {
                return;
            }

            // Check if friend is verified
            if ($invitedFriend->is_verified) {
                $progress->incrementProgress();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process friend invitation', [
                'user' => $user,
                'invited_friend' => $invitedFriend,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process a business visit
     */
    public function processBusinessVisit(User $user, Business $business, $transactionAmount)
    {
        try {
            DB::beginTransaction();

            // Get the visit businesses task
            $task = VerificationTask::where('type', VerificationTask::TYPE_VISIT_BUSINESSES)
                ->active()
                ->first();

            if (!$task) {
                return;
            }

            // Check minimum transaction value
            if ($transactionAmount < $task->getMinimumTransactionValue()) {
                return;
            }

            // Get user's progress for this task
            $progress = UserTaskProgress::where('user_id', $user->id)
                ->where('verification_task_id', $task->id)
                ->first();

            if (!$progress || $progress->is_completed) {
                return;
            }

            // Check if this is a new business visit
            $visitedBusinesses = $progress->metadata['visited_businesses'] ?? [];
            if (!in_array($business->id, $visitedBusinesses)) {
                $visitedBusinesses[] = $business->id;
                $progress->metadata = array_merge($progress->metadata ?? [], [
                    'visited_businesses' => $visitedBusinesses
                ]);
                $progress->incrementProgress();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process business visit', [
                'user' => $user,
                'business' => $business,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process profile completion
     */
    public function processProfileUpdate(User $user)
    {
        try {
            DB::beginTransaction();

            // Get the complete profile task
            $task = VerificationTask::where('type', VerificationTask::TYPE_COMPLETE_PROFILE)
                ->active()
                ->first();

            if (!$task) {
                return;
            }

            // Get user's progress for this task
            $progress = UserTaskProgress::where('user_id', $user->id)
                ->where('verification_task_id', $task->id)
                ->first();

            if (!$progress || $progress->is_completed) {
                return;
            }

            // Check required profile fields
            $requiredFields = $task->getRequiredProfileFields();
            $completedFields = 0;

            foreach ($requiredFields as $field) {
                if ($this->isProfileFieldCompleted($user, $field)) {
                    $completedFields++;
                }
            }

            if ($completedFields === count($requiredFields)) {
                $progress->complete();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process profile update', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if a profile field is completed
     */
    protected function isProfileFieldCompleted(User $user, string $field)
    {
        switch ($field) {
            case 'profile_picture':
                return !empty($user->profile_picture_url);
            case 'full_name':
                return !empty($user->name);
            case 'phone':
                return !empty($user->phone) && $user->is_phone_verified;
            case 'email':
                return !empty($user->email) && $user->is_email_verified;
            case 'address':
                return !empty($user->address);
            default:
                return false;
        }
    }

    /**
     * Award points for completed tasks
     */
    public function awardTaskPoints(UserTaskProgress $progress)
    {
        try {
            if ($progress->points_awarded) {
                return;
            }

            $task = $progress->task;
            
            // Credit points to user's wallet
            $this->walletService->credit(
                $progress->user,
                $task->wallet_type,
                $task->point_reward,
                'Task completion reward: ' . $task->name
            );

            $progress->awardPoints();
        } catch (\Exception $e) {
            Log::error('Failed to award task points', [
                'progress' => $progress,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check and award badges
     */
    public function checkAndAwardBadges(User $user, string $activityType, $activityData = [])
    {
        try {
            DB::beginTransaction();

            $badges = Badge::where('type', $activityType)
                ->active()
                ->get();

            foreach ($badges as $badge) {
                if ($this->isBadgeCriteriaMet($user, $badge, $activityData)) {
                    $this->awardBadge($user, $badge);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to check and award badges', [
                'user' => $user,
                'activity_type' => $activityType,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if badge criteria is met
     */
    protected function isBadgeCriteriaMet(User $user, Badge $badge, $activityData)
    {
        // Check if user already has this badge
        if ($user->badges()->where('badge_id', $badge->id)->exists()) {
            return false;
        }

        switch ($badge->type) {
            case Badge::TYPE_REFERRAL:
                $referralCount = $user->referrals()->count();
                return $referralCount >= $badge->getCriteriaValue('referral_count');

            case Badge::TYPE_ORDER:
                $orderCount = $user->orders()->count();
                return $orderCount >= $badge->getCriteriaValue('order_count');

            case Badge::TYPE_ATTENDANCE:
                $streak = $user->attendanceStreak();
                return $streak >= $badge->getCriteriaValue('streak_days');

            case Badge::TYPE_TYFCB:
                $totalTYFCB = $user->totalTYFCBGiven();
                return $totalTYFCB >= $badge->getCriteriaValue('tyfcb_amount');

            case Badge::TYPE_VERIFICATION:
                return $user->is_verified;

            default:
                return false;
        }
    }

    /**
     * Update leaderboard rankings
     */
    public function updateLeaderboardRankings(Leaderboard $leaderboard)
    {
        try {
            DB::beginTransaction();

            // Get all entries for this leaderboard
            $entries = $leaderboard->entries()
                ->with('user')
                ->get();

            // Calculate scores based on metric
            foreach ($entries as $entry) {
                $score = $this->calculateLeaderboardScore($entry->user, $leaderboard);
                $entry->updateScore($score);
            }

            // Sort entries by score and update ranks
            $entries = $entries->sortByDesc('score');
            $rank = 1;

            foreach ($entries as $entry) {
                $entry->updateRank($rank++);
            }

            $leaderboard->markRefreshed();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update leaderboard rankings', [
                'leaderboard' => $leaderboard,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate leaderboard score for a user
     */
    protected function calculateLeaderboardScore(User $user, Leaderboard $leaderboard)
    {
        switch ($leaderboard->metric) {
            case Leaderboard::METRIC_TOTAL_TYFCB:
                return $user->totalTYFCBGiven();

            case Leaderboard::METRIC_REFERRALS:
                return $user->referrals()->count();

            case Leaderboard::METRIC_POINTS:
                return $user->totalPoints();

            case Leaderboard::METRIC_ATTENDANCE:
                return $user->attendanceStreak();

            case Leaderboard::METRIC_PURCHASE_VALUE:
                return $user->totalPurchaseValue();

            default:
                return 0;
        }
    }

    /**
     * Generate lucky draw ticket
     */
    public function generateLuckyDrawTicket(User $user, $sourceType, $sourceId, $purchaseValue)
    {
        try {
            DB::beginTransaction();

            // Get current active draw
            $draw = LuckyDraw::where('type', LuckyDraw::TYPE_MONTHLY)
                ->where('status', LuckyDraw::STATUS_PENDING)
                ->first();

            if (!$draw) {
                return null;
            }

            // Generate unique ticket number
            $ticketNumber = $this->generateUniqueTicketNumber($draw);

            // Create ticket
            $ticket = LuckyDrawTicket::create([
                'lucky_draw_id' => $draw->id,
                'user_id' => $user->id,
                'ticket_number' => $ticketNumber,
                'purchase_value' => $purchaseValue,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'is_winner' => false
            ]);

            DB::commit();
            return $ticket;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to generate lucky draw ticket', [
                'user' => $user,
                'source_type' => $sourceType,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generate unique ticket number
     */
    protected function generateUniqueTicketNumber(LuckyDraw $draw)
    {
        do {
            $number = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        } while ($draw->tickets()->where('ticket_number', $number)->exists());

        return $number;
    }

    /**
     * Execute lucky draw
     */
    public function executeLuckyDraw(LuckyDraw $draw)
    {
        try {
            DB::beginTransaction();

            // Generate winning numbers
            $winningNumbers = $this->generateWinningNumbers();
            $draw->winning_numbers = $winningNumbers;

            // Check for winners
            $tickets = $draw->tickets;
            $hasWinners = false;

            foreach ($tickets as $ticket) {
                $matches = $this->countMatchingNumbers($ticket->ticket_number, $winningNumbers);
                
                if ($matches >= 3) { // Minimum matches for prize
                    $winAmount = $draw->calculateWinAmount($ticket->purchase_value, $matches);
                    $prizeTier = $matches . '_numbers';
                    
                    $ticket->markAsWinner($winAmount, $prizeTier);
                    $hasWinners = true;

                    // Credit winnings to user's wallet
                    $this->walletService->credit(
                        $ticket->user,
                        Wallet::TYPE_UNIVERSAL,
                        $winAmount,
                        'Lucky Draw winnings: ' . $draw->type . ' draw'
                    );
                }
            }

            // Update draw status
            $draw->status = $hasWinners ? LuckyDraw::STATUS_COMPLETED : LuckyDraw::STATUS_LAPSED;
            $draw->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to execute lucky draw', [
                'draw' => $draw,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generate winning numbers
     */
    protected function generateWinningNumbers()
    {
        $numbers = [];
        while (count($numbers) < 6) {
            $number = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
            if (!in_array($number, $numbers)) {
                $numbers[] = $number;
            }
        }
        return $numbers;
    }

    /**
     * Count matching numbers between ticket and winning numbers
     */
    protected function countMatchingNumbers($ticketNumber, $winningNumbers)
    {
        $matches = 0;
        foreach ($winningNumbers as $winningNumber) {
            if ($this->numbersMatch($ticketNumber, $winningNumber)) {
                $matches++;
            }
        }
        return $matches;
    }

    /**
     * Check if two numbers match
     */
    protected function numbersMatch($number1, $number2)
    {
        // Compare numbers digit by digit
        for ($i = 0; $i < 6; $i++) {
            if ($number1[$i] !== $number2[$i]) {
                return false;
            }
        }
        return true;
    }

    /**
     * Reverse gamification rewards for refunded orders
     */
    public function reversePurchaseGamification($userId, $orderId, $amount, $businessId)
    {
        try {
            DB::beginTransaction();

            // Find the gamification transaction
            $transaction = GamificationTransaction::where('user_id', $userId)
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->where('status', 'completed')
                ->latest()
                ->first();

            if (!$transaction) {
                throw new Exception('No gamification transaction found for this order');
            }

            // Find associated rewards
            $rewards = GamificationReward::where('transaction_id', $transaction->id)
                ->where('status', 'completed')
                ->get();

            foreach ($rewards as $reward) {
                // Reverse points in user's wallet
                $this->walletOperationService->debit(
                    $reward->user->wallet_id,
                    $reward->points,
                    'Gamification reward reversal for refunded order',
                    WalletTransaction::TYPE_REFUND_ADJUSTMENT
                );

                // Update reward status
                $reward->status = 'reversed';
                $reward->reversed_at = now();
                $reward->save();
            }

            // Update transaction status
            $transaction->status = 'reversed';
            $transaction->reversed_at = now();
            $transaction->save();

            DB::commit();

            return true;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error reversing purchase gamification: ' . $e->getMessage());
            throw $e;
        }
    }
} 