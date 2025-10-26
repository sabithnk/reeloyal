<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationPoint;
use App\Models\GamificationTask;
use App\Models\GamificationBadge;
use App\Models\GamificationLuckyDraw;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationAnalyticsController extends Controller
{
    public function getAnalytics(Request $request)
    {
        $dateRange = $this->getDateRange($request);
        
        $data = [
            'total_points' => $this->getTotalPoints($dateRange),
            'active_users' => $this->getActiveUsers($dateRange),
            'tasks_completed' => $this->getTasksCompleted($dateRange),
            'badges_earned' => $this->getBadgesEarned($dateRange),
            'points_distribution' => $this->getPointsDistribution($dateRange),
            'user_engagement' => $this->getUserEngagement($dateRange),
            'top_performers' => $this->getTopPerformers($dateRange),
            'recent_activity' => $this->getRecentActivity($dateRange)
        ];

        return response()->json($data);
    }

    public function exportReport(Request $request)
    {
        $dateRange = $this->getDateRange($request);
        $format = $request->input('format', 'pdf');
        
        $data = [
            'date_range' => $this->formatDateRange($dateRange),
            'summary' => [
                'total_points' => $this->getTotalPoints($dateRange),
                'active_users' => $this->getActiveUsers($dateRange),
                'tasks_completed' => $this->getTasksCompleted($dateRange),
                'badges_earned' => $this->getBadgesEarned($dateRange)
            ],
            'points_distribution' => $this->getPointsDistribution($dateRange),
            'user_engagement' => $this->getUserEngagement($dateRange),
            'top_performers' => $this->getTopPerformers($dateRange),
            'recent_activity' => $this->getRecentActivity($dateRange)
        ];

        if ($format === 'pdf') {
            return $this->generatePDF($data);
        } else {
            return $this->generateExcel($data);
        }
    }

    private function getDateRange(Request $request)
    {
        $dateRange = $request->input('date_range', 'last7days');
        $startDate = null;
        $endDate = Carbon::now();

        switch ($dateRange) {
            case 'today':
                $startDate = Carbon::today();
                break;
            case 'yesterday':
                $startDate = Carbon::yesterday();
                $endDate = Carbon::yesterday()->endOfDay();
                break;
            case 'last7days':
                $startDate = Carbon::now()->subDays(7);
                break;
            case 'last30days':
                $startDate = Carbon::now()->subDays(30);
                break;
            case 'thisMonth':
                $startDate = Carbon::now()->startOfMonth();
                break;
            case 'lastMonth':
                $startDate = Carbon::now()->subMonth()->startOfMonth();
                $endDate = Carbon::now()->subMonth()->endOfMonth();
                break;
            case 'custom':
                $startDate = Carbon::parse($request->input('start_date'));
                $endDate = Carbon::parse($request->input('end_date'));
                break;
        }

        return [
            'start' => $startDate,
            'end' => $endDate
        ];
    }

    private function getTotalPoints($dateRange)
    {
        return GamificationPoint::whereBetween('created_at', [
            $dateRange['start'],
            $dateRange['end']
        ])->sum('points');
    }

    private function getActiveUsers($dateRange)
    {
        return User::whereHas('gamificationPoints', function ($query) use ($dateRange) {
            $query->whereBetween('created_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        })->count();
    }

    private function getTasksCompleted($dateRange)
    {
        return GamificationTask::where('status', 'completed')
            ->whereBetween('completed_at', [
                $dateRange['start'],
                $dateRange['end']
            ])->count();
    }

    private function getBadgesEarned($dateRange)
    {
        return GamificationBadge::whereBetween('earned_at', [
            $dateRange['start'],
            $dateRange['end']
        ])->count();
    }

    private function getPointsDistribution($dateRange)
    {
        $points = GamificationPoint::whereBetween('created_at', [
            $dateRange['start'],
            $dateRange['end']
        ])
        ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(points) as total'))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return [
            'labels' => $points->pluck('date')->map(function ($date) {
                return Carbon::parse($date)->format('M d');
            }),
            'values' => $points->pluck('total')
        ];
    }

    private function getUserEngagement($dateRange)
    {
        $totalUsers = User::count();
        $activeUsers = $this->getActiveUsers($dateRange);
        $taskUsers = User::whereHas('completedTasks', function ($query) use ($dateRange) {
            $query->whereBetween('completed_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        })->count();
        $badgeUsers = User::whereHas('badges', function ($query) use ($dateRange) {
            $query->whereBetween('earned_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        })->count();

        return [
            'labels' => ['Active Users', 'Task Users', 'Badge Users', 'Inactive Users'],
            'values' => [
                $activeUsers,
                $taskUsers,
                $badgeUsers,
                $totalUsers - $activeUsers
            ]
        ];
    }

    private function getTopPerformers($dateRange)
    {
        return User::withCount(['gamificationPoints' => function ($query) use ($dateRange) {
            $query->whereBetween('created_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        }])
        ->withCount(['completedTasks' => function ($query) use ($dateRange) {
            $query->whereBetween('completed_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        }])
        ->withCount(['badges' => function ($query) use ($dateRange) {
            $query->whereBetween('earned_at', [
                $dateRange['start'],
                $dateRange['end']
            ]);
        }])
        ->orderBy('gamification_points_count', 'desc')
        ->limit(10)
        ->get()
        ->map(function ($user) {
            return [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar_url,
                'points' => $user->gamification_points_count,
                'tasks_completed' => $user->completed_tasks_count,
                'badges_earned' => $user->badges_count
            ];
        });
    }

    private function getRecentActivity($dateRange)
    {
        $activities = collect();

        // Points activities
        $points = GamificationPoint::with('user')
            ->whereBetween('created_at', [
                $dateRange['start'],
                $dateRange['end']
            ])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($point) {
                return [
                    'type' => 'points',
                    'title' => 'Points Earned',
                    'description' => "{$point->user->name} earned {$point->points} points",
                    'created_at' => $point->created_at
                ];
            });

        // Badge activities
        $badges = GamificationBadge::with('user')
            ->whereBetween('earned_at', [
                $dateRange['start'],
                $dateRange['end']
            ])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($badge) {
                return [
                    'type' => 'badge',
                    'title' => 'Badge Earned',
                    'description' => "{$badge->user->name} earned the {$badge->name} badge",
                    'created_at' => $badge->earned_at
                ];
            });

        // Task activities
        $tasks = GamificationTask::with('user')
            ->where('status', 'completed')
            ->whereBetween('completed_at', [
                $dateRange['start'],
                $dateRange['end']
            ])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($task) {
                return [
                    'type' => 'task',
                    'title' => 'Task Completed',
                    'description' => "{$task->user->name} completed {$task->name}",
                    'created_at' => $task->completed_at
                ];
            });

        return $activities->concat($points)
            ->concat($badges)
            ->concat($tasks)
            ->sortByDesc('created_at')
            ->values()
            ->take(10);
    }

    private function formatDateRange($dateRange)
    {
        return [
            'start' => $dateRange['start']->format('Y-m-d'),
            'end' => $dateRange['end']->format('Y-m-d')
        ];
    }

    private function generatePDF($data)
    {
        // Implement PDF generation
        // You can use packages like dompdf or barryvdh/laravel-dompdf
    }

    private function generateExcel($data)
    {
        // Implement Excel generation
        // You can use packages like maatwebsite/excel
    }
} 