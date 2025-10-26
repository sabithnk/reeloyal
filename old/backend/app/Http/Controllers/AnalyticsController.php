<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Member;
use App\Models\Event;
use App\Models\Transaction;
use App\Models\Activity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function dashboard(Chapter $chapter)
    {
        // Member Statistics
        $totalMembers = $chapter->members()->count();
        $lastMonthMembers = $chapter->members()
            ->where('created_at', '<', Carbon::now()->startOfMonth())
            ->count();
        $memberGrowth = $lastMonthMembers > 0 
            ? round((($totalMembers - $lastMonthMembers) / $lastMonthMembers) * 100, 1)
            : 0;

        // Event Statistics
        $activeEvents = $chapter->events()
            ->where('start_date', '>=', Carbon::now())
            ->count();
        $upcomingEvents = $chapter->events()
            ->where('start_date', '>', Carbon::now())
            ->count();

        // Financial Statistics
        $totalRevenue = $chapter->transactions()
            ->where('type', 'income')
            ->sum('amount');
        $lastMonthRevenue = $chapter->transactions()
            ->where('type', 'income')
            ->where('created_at', '<', Carbon::now()->startOfMonth())
            ->sum('amount');
        $revenueGrowth = $lastMonthRevenue > 0
            ? round((($totalRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1)
            : 0;

        // Engagement Statistics
        $totalActivities = $chapter->activities()->count();
        $activeMembers = $chapter->members()
            ->where('last_activity_at', '>=', Carbon::now()->subDays(30))
            ->count();
        $engagementRate = $totalMembers > 0
            ? round(($activeMembers / $totalMembers) * 100, 1)
            : 0;
        $lastMonthEngagement = $chapter->members()
            ->where('last_activity_at', '>=', Carbon::now()->subDays(60))
            ->where('last_activity_at', '<', Carbon::now()->subDays(30))
            ->count();
        $engagementGrowth = $lastMonthEngagement > 0
            ? round((($activeMembers - $lastMonthEngagement) / $lastMonthEngagement) * 100, 1)
            : 0;

        // Member Growth Trend
        $memberGrowthData = $chapter->members()
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('count(*) as count'))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Member Demographics
        $memberDemographics = collect([
            [
                'label' => 'Male',
                'value' => $chapter->members()->where('gender', 'male')->count()
            ],
            [
                'label' => 'Female',
                'value' => $chapter->members()->where('gender', 'female')->count()
            ],
            [
                'label' => 'Other',
                'value' => $chapter->members()->where('gender', 'other')->count()
            ]
        ]);

        // Event Attendance
        $eventAttendance = $chapter->events()
            ->select('title as event', 'attendance_count as count')
            ->orderBy('start_date', 'desc')
            ->limit(5)
            ->get();

        // Revenue vs Expenses
        $revenueExpenses = $chapter->transactions()
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as revenue'),
                DB::raw('SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expenses')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Recent Activity
        $recentActivities = $chapter->activities()
            ->with('user')
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($activity) {
                return (object) [
                    'title' => $activity->title,
                    'description' => $activity->description,
                    'type_icon' => $this->getActivityIcon($activity->type),
                    'type_color' => $this->getActivityColor($activity->type),
                    'created_at' => $activity->created_at
                ];
            });

        // Top Performers
        $topPerformers = $chapter->members()
            ->withCount('activities as contribution_count')
            ->orderBy('contribution_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($member) {
                return (object) [
                    'name' => $member->name,
                    'role' => $member->role,
                    'avatar' => $member->avatar_url,
                    'contribution_count' => $member->contribution_count
                ];
            });

        return view('analytics.dashboard', compact(
            'totalMembers',
            'memberGrowth',
            'activeEvents',
            'upcomingEvents',
            'totalRevenue',
            'revenueGrowth',
            'engagementRate',
            'engagementGrowth',
            'memberGrowthData',
            'memberDemographics',
            'eventAttendance',
            'revenueExpenses',
            'recentActivities',
            'topPerformers'
        ));
    }

    protected function getActivityIcon($type)
    {
        return match($type) {
            'member_joined' => 'user-plus',
            'event_created' => 'calendar-plus',
            'event_updated' => 'calendar-edit',
            'transaction' => 'dollar-sign',
            'announcement' => 'bullhorn',
            default => 'info-circle'
        };
    }

    protected function getActivityColor($type)
    {
        return match($type) {
            'member_joined' => 'success',
            'event_created' => 'primary',
            'event_updated' => 'info',
            'transaction' => 'warning',
            'announcement' => 'danger',
            default => 'secondary'
        };
    }
} 