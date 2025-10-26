<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Models\UserTask;
use App\Models\UserBadge;
use App\Models\LuckyDrawTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the gamification dashboard
     */
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_points' => User::sum('points'),
            'active_tasks' => Task::where('is_active', true)->count(),
            'total_badges' => Badge::where('is_active', true)->count(),
            'active_lucky_draws' => LuckyDraw::where('is_active', true)->count(),
            'total_task_completions' => UserTask::where('is_completed', true)->count(),
            'total_badge_awards' => UserBadge::count(),
            'total_lucky_draw_tickets' => LuckyDrawTicket::count(),
        ];

        $recentActivities = $this->getRecentActivities();
        $topUsers = $this->getTopUsers();

        return view('admin.gamification.dashboard', compact('stats', 'recentActivities', 'topUsers'));
    }

    /**
     * Get recent activities across all gamification features
     */
    protected function getRecentActivities()
    {
        $activities = collect();

        // Task completions
        $activities = $activities->concat(
            UserTask::with(['user', 'task'])
                ->where('is_completed', true)
                ->latest('completed_at')
                ->take(10)
                ->get()
                ->map(function ($userTask) {
                    return [
                        'type' => 'task',
                        'user' => $userTask->user->name,
                        'description' => "Completed task: {$userTask->task->name}",
                        'points' => $userTask->task->points,
                        'created_at' => $userTask->completed_at
                    ];
                })
        );

        // Badge awards
        $activities = $activities->concat(
            UserBadge::with(['user', 'badge'])
                ->latest('earned_at')
                ->take(10)
                ->get()
                ->map(function ($userBadge) {
                    return [
                        'type' => 'badge',
                        'user' => $userBadge->user->name,
                        'description' => "Earned badge: {$userBadge->badge->name}",
                        'points' => null,
                        'created_at' => $userBadge->earned_at
                    ];
                })
        );

        // Lucky draw wins
        $activities = $activities->concat(
            LuckyDrawTicket::with(['user', 'luckyDraw'])
                ->where('is_winner', true)
                ->latest('created_at')
                ->take(10)
                ->get()
                ->map(function ($ticket) {
                    return [
                        'type' => 'lucky_draw',
                        'user' => $ticket->user->name,
                        'description' => "Won lucky draw: {$ticket->luckyDraw->name}",
                        'points' => null,
                        'created_at' => $ticket->created_at
                    ];
                })
        );

        return $activities->sortByDesc('created_at')->take(10);
    }

    /**
     * Get top users by points
     */
    protected function getTopUsers()
    {
        return User::select('id', 'name', 'points')
            ->withCount(['userTasks as completed_tasks' => function ($query) {
                $query->where('is_completed', true);
            }])
            ->withCount('badges')
            ->withCount(['luckyDrawTickets as lucky_draw_wins' => function ($query) {
                $query->where('is_winner', true);
            }])
            ->orderByDesc('points')
            ->take(10)
            ->get();
    }
} 