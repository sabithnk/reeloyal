<?php

namespace App\Services;

use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Models\GamificationActivity;

class GamificationActivityService
{
    /**
     * Log a task completion activity.
     */
    public function logTaskCompletion(User $user, Task $task, int $pointsEarned): void
    {
        GamificationActivity::create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'action' => 'task_completed',
            'details' => "Completed task: {$task->name}",
            'points_earned' => $pointsEarned,
        ]);
    }

    /**
     * Log a badge award activity.
     */
    public function logBadgeAward(User $user, Badge $badge): void
    {
        GamificationActivity::create([
            'user_id' => $user->id,
            'badge_id' => $badge->id,
            'action' => 'badge_awarded',
            'details' => "Awarded badge: {$badge->name}",
        ]);
    }

    /**
     * Log a lucky draw ticket purchase activity.
     */
    public function logTicketPurchase(User $user, LuckyDraw $luckyDraw, int $quantity): void
    {
        GamificationActivity::create([
            'user_id' => $user->id,
            'lucky_draw_id' => $luckyDraw->id,
            'action' => 'ticket_purchased',
            'details' => "Purchased {$quantity} tickets for {$luckyDraw->name}",
        ]);
    }

    /**
     * Log a lucky draw win activity.
     */
    public function logLuckyDrawWin(User $user, LuckyDraw $luckyDraw): void
    {
        GamificationActivity::create([
            'user_id' => $user->id,
            'lucky_draw_id' => $luckyDraw->id,
            'action' => 'lucky_draw_won',
            'details' => "Won lucky draw: {$luckyDraw->name}",
        ]);
    }

    /**
     * Get recent activities for a user.
     */
    public function getUserRecentActivities(User $user, int $limit = 10)
    {
        return GamificationActivity::with(['task', 'badge', 'luckyDraw'])
            ->where('user_id', $user->id)
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Get recent activities for the admin dashboard.
     */
    public function getRecentActivities(int $limit = 10)
    {
        return GamificationActivity::with(['user', 'task', 'badge', 'luckyDraw'])
            ->latest()
            ->take($limit)
            ->get();
    }
} 