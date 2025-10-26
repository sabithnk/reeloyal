<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationActivity;
use App\Models\GamificationBadge;
use App\Models\GamificationLuckyDraw;
use App\Models\GamificationTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationReportsController extends Controller
{
    /**
     * Show the gamification reports dashboard.
     */
    public function index()
    {
        // Get summary statistics
        $totalPoints = GamificationActivity::sum('points');
        $activeUsers = User::whereHas('gamificationActivities')->count();
        $totalBadges = DB::table('gamification_badge_user')->count();
        $totalTickets = GamificationLuckyDraw::sum('total_tickets');

        // Get top users
        $topUsers = User::withCount(['badges', 'completedTasks'])
            ->withSum('gamificationActivities', 'points')
            ->orderByDesc('gamification_activities_sum_points')
            ->limit(10)
            ->get();

        // Get recent activity
        $recentActivity = GamificationActivity::with('user')
            ->latest()
            ->limit(10)
            ->get();

        // Get points distribution data
        $pointsChart = $this->getPointsChartData();

        // Get badge distribution data
        $badgeChart = $this->getBadgeChartData();

        return view('admin.gamification.reports.index', compact(
            'totalPoints',
            'activeUsers',
            'totalBadges',
            'totalTickets',
            'topUsers',
            'recentActivity',
            'pointsChart',
            'badgeChart'
        ));
    }

    /**
     * Get points distribution data for the chart.
     */
    public function getPointsChartData(Request $request)
    {
        $range = $request->input('range', 'month');
        $endDate = Carbon::now();
        
        switch ($range) {
            case 'week':
                $startDate = $endDate->copy()->subWeek();
                $format = 'D';
                break;
            case 'year':
                $startDate = $endDate->copy()->subYear();
                $format = 'M Y';
                break;
            default: // month
                $startDate = $endDate->copy()->subMonth();
                $format = 'M d';
        }

        $points = GamificationActivity::select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d') as date"),
                DB::raw('SUM(points) as total_points')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $data = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $dateStr = $currentDate->format('Y-m-d');
            $point = $points->firstWhere('date', $dateStr);
            
            $labels[] = $currentDate->format($format);
            $data[] = $point ? $point->total_points : 0;
            
            $currentDate->addDay();
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

    /**
     * Get badge distribution data for the chart.
     */
    private function getBadgeChartData()
    {
        $badges = GamificationBadge::withCount('users')
            ->orderByDesc('users_count')
            ->limit(10)
            ->get();

        return [
            'labels' => $badges->pluck('name'),
            'data' => $badges->pluck('users_count')
        ];
    }

    /**
     * Export gamification data.
     */
    public function export(Request $request)
    {
        $type = $request->input('type', 'all');
        
        switch ($type) {
            case 'points':
                return $this->exportPointsData();
            case 'badges':
                return $this->exportBadgesData();
            case 'lucky_draws':
                return $this->exportLuckyDrawsData();
            default:
                return $this->exportAllData();
        }
    }

    /**
     * Export points data.
     */
    private function exportPointsData()
    {
        $activities = GamificationActivity::with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = [
            'User',
            'Activity',
            'Points',
            'Date'
        ];

        $rows = $activities->map(function ($activity) {
            return [
                $activity->user->name,
                $activity->description,
                $activity->points,
                $activity->created_at->format('Y-m-d H:i:s')
            ];
        });

        return $this->generateCsv('points_export.csv', $headers, $rows);
    }

    /**
     * Export badges data.
     */
    private function exportBadgesData()
    {
        $badges = GamificationBadge::withCount('users')
            ->orderBy('name')
            ->get();

        $headers = [
            'Badge Name',
            'Description',
            'Criteria Type',
            'Threshold',
            'Users Earned',
            'Created At'
        ];

        $rows = $badges->map(function ($badge) {
            return [
                $badge->name,
                $badge->description,
                $badge->criteria_type,
                $badge->threshold,
                $badge->users_count,
                $badge->created_at->format('Y-m-d H:i:s')
            ];
        });

        return $this->generateCsv('badges_export.csv', $headers, $rows);
    }

    /**
     * Export lucky draws data.
     */
    private function exportLuckyDrawsData()
    {
        $luckyDraws = GamificationLuckyDraw::withCount('tickets')
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = [
            'Name',
            'Prize',
            'Ticket Price',
            'Total Tickets',
            'Winners',
            'Start Date',
            'End Date',
            'Status'
        ];

        $rows = $luckyDraws->map(function ($draw) {
            return [
                $draw->name,
                $draw->prize,
                $draw->ticket_price,
                $draw->tickets_count,
                $draw->winners->count(),
                $draw->start_date->format('Y-m-d H:i:s'),
                $draw->end_date->format('Y-m-d H:i:s'),
                $draw->status
            ];
        });

        return $this->generateCsv('lucky_draws_export.csv', $headers, $rows);
    }

    /**
     * Export all gamification data.
     */
    private function exportAllData()
    {
        // Create a ZIP file containing all exports
        $zip = new \ZipArchive();
        $zipName = 'gamification_export_' . date('Y-m-d_His') . '.zip';
        $zip->open($zipName, \ZipArchive::CREATE);

        // Add points data
        $pointsData = $this->exportPointsData();
        $zip->addFromString('points.csv', $pointsData->getContent());

        // Add badges data
        $badgesData = $this->exportBadgesData();
        $zip->addFromString('badges.csv', $badgesData->getContent());

        // Add lucky draws data
        $luckyDrawsData = $this->exportLuckyDrawsData();
        $zip->addFromString('lucky_draws.csv', $luckyDrawsData->getContent());

        $zip->close();

        return response()->download($zipName)->deleteFileAfterSend();
    }

    /**
     * Generate a CSV file.
     */
    private function generateCsv($filename, $headers, $rows)
    {
        $handle = fopen('php://temp', 'r+');
        
        // Add headers
        fputcsv($handle, $headers);
        
        // Add rows
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Show user activity report.
     */
    public function userActivity(Request $request)
    {
        $users = User::orderBy('name')->get();
        $selectedUser = null;
        $userStats = [];
        $userActivities = collect();
        $userBadges = collect();
        $userTasks = collect();
        $pointsChart = ['labels' => [], 'data' => []];

        if ($request->has('user_id')) {
            $selectedUser = User::findOrFail($request->user_id);
            $dateRange = $request->input('date_range', now()->subMonth()->format('Y-m-d'));

            // Get user statistics
            $userStats = [
                'total_points' => $selectedUser->gamificationActivities()->sum('points'),
                'badges_count' => $selectedUser->badges()->count(),
                'tasks_completed' => $selectedUser->completedTasks()->count(),
                'lucky_draw_wins' => $selectedUser->luckyDrawWins()->count(),
            ];

            // Get user activities
            $userActivities = $selectedUser->gamificationActivities()
                ->whereDate('created_at', '>=', $dateRange)
                ->orderBy('created_at', 'desc')
                ->get();

            // Get user badges
            $userBadges = $selectedUser->badges()
                ->withPivot('created_at')
                ->orderBy('pivot_created_at', 'desc')
                ->get();

            // Get user tasks
            $userTasks = $selectedUser->tasks()
                ->withPivot(['progress', 'completed', 'updated_at'])
                ->orderBy('pivot_updated_at', 'desc')
                ->get();

            // Get points chart data
            $pointsChart = $this->getUserPointsChartData($selectedUser, $dateRange);
        }

        return view('admin.gamification.reports.user-activity', compact(
            'users',
            'selectedUser',
            'userStats',
            'userActivities',
            'userBadges',
            'userTasks',
            'pointsChart'
        ));
    }

    /**
     * Get user points chart data.
     */
    private function getUserPointsChartData(User $user, string $dateRange)
    {
        $startDate = Carbon::parse($dateRange);
        $endDate = Carbon::now();

        $points = $user->gamificationActivities()
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d') as date"),
                DB::raw('SUM(points) as total_points')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $data = [];
        $currentDate = $startDate->copy();

        while ($currentDate <= $endDate) {
            $dateStr = $currentDate->format('Y-m-d');
            $point = $points->firstWhere('date', $dateStr);
            
            $labels[] = $currentDate->format('M d');
            $data[] = $point ? $point->total_points : 0;
            
            $currentDate->addDay();
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

    /**
     * Export user activity report.
     */
    public function exportUserReport(Request $request)
    {
        $user = User::findOrFail($request->user_id);
        $dateRange = $request->input('date_range', now()->subMonth()->format('Y-m-d'));

        // Get user activities
        $activities = $user->gamificationActivities()
            ->whereDate('created_at', '>=', $dateRange)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get user badges
        $badges = $user->badges()
            ->withPivot('created_at')
            ->orderBy('pivot_created_at', 'desc')
            ->get();

        // Get user tasks
        $tasks = $user->tasks()
            ->withPivot(['progress', 'completed', 'updated_at'])
            ->orderBy('pivot_updated_at', 'desc')
            ->get();

        // Create CSV content
        $headers = [
            'Activity Type',
            'Description',
            'Points',
            'Date'
        ];

        $rows = [];

        // Add activities
        foreach ($activities as $activity) {
            $rows[] = [
                'Activity',
                $activity->description,
                $activity->points,
                $activity->created_at->format('Y-m-d H:i:s')
            ];
        }

        // Add badges
        foreach ($badges as $badge) {
            $rows[] = [
                'Badge Earned',
                $badge->name,
                '',
                $badge->pivot->created_at->format('Y-m-d H:i:s')
            ];
        }

        // Add tasks
        foreach ($tasks as $task) {
            $rows[] = [
                'Task Progress',
                $task->name,
                $task->pivot->progress . '%',
                $task->pivot->updated_at->format('Y-m-d H:i:s')
            ];
        }

        return $this->generateCsv(
            'user_activity_' . $user->id . '_' . date('Y-m-d') . '.csv',
            $headers,
            $rows
        );
    }

    /**
     * Show comparative analytics.
     */
    public function comparative(Request $request)
    {
        $metric = $request->input('metric', 'points');
        $dateRange = $request->input('date_range', 'month');
        $userGroup = $request->input('user_group');

        // Get date range
        $endDate = Carbon::now();
        switch ($dateRange) {
            case 'week':
                $startDate = $endDate->copy()->subWeek();
                break;
            case 'quarter':
                $startDate = $endDate->copy()->subQuarter();
                break;
            case 'year':
                $startDate = $endDate->copy()->subYear();
                break;
            default: // month
                $startDate = $endDate->copy()->subMonth();
        }

        // Get user query
        $query = User::query();

        // Apply user group filter
        if ($userGroup) {
            switch ($userGroup) {
                case 'active':
                    $query->whereHas('gamificationActivities', function ($q) use ($startDate) {
                        $q->where('created_at', '>=', $startDate);
                    });
                    break;
                case 'new':
                    $query->where('created_at', '>=', $startDate);
                    break;
                case 'vip':
                    $query->whereHas('badges', function ($q) {
                        $q->where('name', 'VIP Member');
                    });
                    break;
            }
        }

        // Get comparison data
        $comparisonData = $query->withCount(['badges', 'completedTasks', 'luckyDrawWins'])
            ->withSum('gamificationActivities', 'points')
            ->get()
            ->map(function ($user) use ($metric) {
                // Calculate engagement score (weighted average of all metrics)
                $engagementScore = (
                    ($user->gamification_activities_sum_points / 1000) * 0.4 +
                    ($user->badges_count / 10) * 0.3 +
                    ($user->completed_tasks_count / 20) * 0.2 +
                    ($user->lucky_draw_wins_count / 5) * 0.1
                ) * 100;

                return (object) [
                    'name' => $user->name,
                    'total_points' => $user->gamification_activities_sum_points ?? 0,
                    'badges_count' => $user->badges_count,
                    'tasks_completed' => $user->completed_tasks_count,
                    'lucky_draw_wins' => $user->lucky_draw_wins_count,
                    'engagement_score' => min(round($engagementScore), 100)
                ];
            })
            ->sortByDesc(function ($user) use ($metric) {
                return $user->{$metric . '_count'} ?? $user->{'total_' . $metric};
            })
            ->values()
            ->map(function ($user, $index) {
                $user->rank = $index + 1;
                return $user;
            });

        // Get top performers data
        $topPerformers = [
            'labels' => $comparisonData->take(10)->pluck('name'),
            'data' => $comparisonData->take(10)->map(function ($user) use ($metric) {
                return $user->{$metric . '_count'} ?? $user->{'total_' . $metric};
            })
        ];

        // Get distribution data
        $distribution = $this->getDistributionData($comparisonData, $metric);

        // Generate insights
        $insights = $this->generateInsights($comparisonData, $metric);

        // Generate recommendations
        $recommendations = $this->generateRecommendations($comparisonData, $metric);

        return view('admin.gamification.reports.comparative', compact(
            'comparisonData',
            'topPerformers',
            'distribution',
            'insights',
            'recommendations'
        ));
    }

    /**
     * Get distribution data for the chart.
     */
    private function getDistributionData($data, $metric)
    {
        $ranges = [
            '0-20%' => 0,
            '21-40%' => 0,
            '41-60%' => 0,
            '61-80%' => 0,
            '81-100%' => 0
        ];

        $maxValue = $data->max(function ($user) use ($metric) {
            return $user->{$metric . '_count'} ?? $user->{'total_' . $metric};
        });

        foreach ($data as $user) {
            $value = $user->{$metric . '_count'} ?? $user->{'total_' . $metric};
            $percentage = ($value / $maxValue) * 100;

            if ($percentage <= 20) {
                $ranges['0-20%']++;
            } elseif ($percentage <= 40) {
                $ranges['21-40%']++;
            } elseif ($percentage <= 60) {
                $ranges['41-60%']++;
            } elseif ($percentage <= 80) {
                $ranges['61-80%']++;
            } else {
                $ranges['81-100%']++;
            }
        }

        return [
            'labels' => array_keys($ranges),
            'data' => array_values($ranges)
        ];
    }

    /**
     * Generate insights based on the data.
     */
    private function generateInsights($data, $metric)
    {
        $insights = collect();

        // Average performance
        $avgValue = $data->avg(function ($user) use ($metric) {
            return $user->{$metric . '_count'} ?? $user->{'total_' . $metric};
        });
        $insights->push((object) [
            'title' => 'Average Performance',
            'description' => "The average user has achieved " . number_format($avgValue) . " " . str_replace('_', ' ', $metric)
        ]);

        // Top performer
        $topUser = $data->first();
        $insights->push((object) [
            'title' => 'Top Performer',
            'description' => "{$topUser->name} leads with " . number_format($topUser->{$metric . '_count'} ?? $topUser->{'total_' . $metric}) . " " . str_replace('_', ' ', $metric)
        ]);

        // Engagement level
        $avgEngagement = $data->avg('engagement_score');
        $insights->push((object) [
            'title' => 'Overall Engagement',
            'description' => "Average engagement score is " . round($avgEngagement) . "%"
        ]);

        return $insights;
    }

    /**
     * Generate recommendations based on the data.
     */
    private function generateRecommendations($data, $metric)
    {
        $recommendations = collect();

        // Low performers
        $lowPerformers = $data->filter(function ($user) use ($metric) {
            return ($user->{$metric . '_count'} ?? $user->{'total_' . $metric}) < $data->avg(function ($u) use ($metric) {
                return $u->{$metric . '_count'} ?? $u->{'total_' . $metric};
            });
        });

        if ($lowPerformers->isNotEmpty()) {
            $recommendations->push((object) [
                'title' => 'Engage Low Performers',
                'description' => "Consider targeted campaigns for " . $lowPerformers->count() . " users below average performance"
            ]);
        }

        // High potential
        $highPotential = $data->filter(function ($user) {
            return $user->engagement_score > 70 && $user->rank > 10;
        });

        if ($highPotential->isNotEmpty()) {
            $recommendations->push((object) [
                'title' => 'Recognize High Potential',
                'description' => "Identify and reward " . $highPotential->count() . " users showing high engagement"
            ]);
        }

        // Metric-specific recommendations
        switch ($metric) {
            case 'points':
                $recommendations->push((object) [
                    'title' => 'Points Optimization',
                    'description' => "Review point distribution to ensure balanced reward system"
                ]);
                break;
            case 'badges':
                $recommendations->push((object) [
                    'title' => 'Badge Diversity',
                    'description' => "Consider introducing new badge types to increase engagement"
                ]);
                break;
            case 'tasks':
                $recommendations->push((object) [
                    'title' => 'Task Completion',
                    'description' => "Analyze task difficulty and adjust completion requirements"
                ]);
                break;
            case 'lucky_draws':
                $recommendations->push((object) [
                    'title' => 'Lucky Draw Engagement',
                    'description' => "Review ticket pricing and prize distribution"
                ]);
                break;
        }

        return $recommendations;
    }

    /**
     * Export comparative report.
     */
    public function exportComparativeReport(Request $request)
    {
        $metric = $request->input('metric', 'points');
        $dateRange = $request->input('date_range', 'month');
        $userGroup = $request->input('user_group');

        // Get the same data as the view
        $data = $this->getComparativeData($request);

        // Create CSV content
        $headers = [
            'User',
            'Total Points',
            'Badges Earned',
            'Tasks Completed',
            'Lucky Draw Wins',
            'Engagement Score',
            'Rank'
        ];

        $rows = $data->map(function ($user) {
            return [
                $user->name,
                $user->total_points,
                $user->badges_count,
                $user->tasks_completed,
                $user->lucky_draw_wins,
                $user->engagement_score . '%',
                $user->rank
            ];
        });

        return $this->generateCsv(
            'comparative_report_' . date('Y-m-d') . '.csv',
            $headers,
            $rows
        );
    }
} 