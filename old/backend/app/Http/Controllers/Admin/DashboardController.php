<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Committee;
use App\Models\Chapter;
use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Get summary statistics
        $stats = [
            'total_members' => Member::count(),
            'total_contributions' => Contribution::count(),
            'total_events' => Event::count(),
            'total_committees' => Committee::count(),
            'total_chapters' => Chapter::count(),
            'total_amount' => Contribution::sum('amount'),
            'pending_contributions' => Contribution::where('status', 'pending')->count(),
            'upcoming_events' => Event::where('start_date', '>', now())->count(),
            'active_members' => Member::where('status', 'active')->count(),
            'monthly_contributions' => Contribution::whereMonth('created_at', now()->month)->sum('amount'),
            'yearly_contributions' => Contribution::whereYear('created_at', now()->year)->sum('amount'),
            'average_contribution' => Contribution::avg('amount'),
            'total_committees_members' => Committee::withCount('members')->get()->sum('members_count'),
            'total_event_participants' => Event::withCount('participants')->get()->sum('participants_count')
        ];

        // Get recent activities
        $recentActivities = ActivityLog::with(['subject', 'causer'])
            ->latest()
            ->take(10)
            ->get();

        // Get recent notifications
        $recentNotifications = Notification::where('notifiable_type', 'App\Models\User')
            ->where('notifiable_id', auth()->id())
            ->latest()
            ->take(5)
            ->get();

        // Get contribution trends
        $contributionTrends = Contribution::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        // Get contribution types distribution
        $contributionTypes = Contribution::select(
            'contribution_type_id',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->with('contributionType')
        ->groupBy('contribution_type_id')
        ->get();

        // Get member statistics by chapter
        $chapterStats = Chapter::withCount('members')
            ->withSum('members', 'total_contributions')
            ->get();

        // Get upcoming events
        $upcomingEvents = Event::with('chapter')
            ->where('start_date', '>', now())
            ->orderBy('start_date')
            ->take(5)
            ->get();

        // Get monthly contribution trends for the year
        $monthlyTrends = Contribution::select(
            DB::raw('MONTH(created_at) as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->whereYear('created_at', now()->year)
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        // Get top contributors
        $topContributors = Member::withSum('contributions', 'amount')
            ->orderByDesc('contributions_sum_amount')
            ->take(5)
            ->get();

        // Get committee performance metrics
        $committeeMetrics = Committee::withCount(['members', 'events'])
            ->withSum('events', 'budget')
            ->get();

        // Get event statistics
        $eventStats = [
            'total_participants' => Event::withCount('participants')->get()->sum('participants_count'),
            'total_budget' => Event::sum('budget'),
            'average_participants' => Event::withCount('participants')->get()->avg('participants_count'),
            'upcoming_events_count' => Event::where('start_date', '>', now())->count(),
            'past_events_count' => Event::where('end_date', '<', now())->count()
        ];

        // Get member growth trends
        $memberGrowth = Member::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentActivities',
            'recentNotifications',
            'contributionTrends',
            'contributionTypes',
            'chapterStats',
            'upcomingEvents',
            'monthlyTrends',
            'topContributors',
            'committeeMetrics',
            'eventStats',
            'memberGrowth'
        ));
    }

    public function getStats()
    {
        $stats = [
            'total_members' => Member::count(),
            'total_contributions' => Contribution::count(),
            'total_events' => Event::count(),
            'total_committees' => Committee::count(),
            'total_chapters' => Chapter::count(),
            'total_amount' => Contribution::sum('amount'),
            'pending_contributions' => Contribution::where('status', 'pending')->count(),
            'upcoming_events' => Event::where('start_date', '>', now())->count(),
            'active_members' => Member::where('status', 'active')->count(),
            'monthly_contributions' => Contribution::whereMonth('created_at', now()->month)->sum('amount'),
            'yearly_contributions' => Contribution::whereYear('created_at', now()->year)->sum('amount'),
            'average_contribution' => Contribution::avg('amount'),
            'total_committees_members' => Committee::withCount('members')->get()->sum('members_count'),
            'total_event_participants' => Event::withCount('participants')->get()->sum('participants_count')
        ];

        return response()->json($stats);
    }

    public function getContributionTrends()
    {
        $trends = Contribution::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return response()->json($trends);
    }

    public function getContributionTypes()
    {
        $types = Contribution::select(
            'contribution_type_id',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->with('contributionType')
        ->groupBy('contribution_type_id')
        ->get();

        return response()->json($types);
    }

    public function getChapterStats()
    {
        $stats = Chapter::withCount('members')
            ->withSum('members', 'total_contributions')
            ->get();

        return response()->json($stats);
    }

    public function getUpcomingEvents()
    {
        $events = Event::with('chapter')
            ->where('start_date', '>', now())
            ->orderBy('start_date')
            ->take(5)
            ->get();

        return response()->json($events);
    }

    public function getMonthlyTrends()
    {
        $trends = Contribution::select(
            DB::raw('MONTH(created_at) as month'),
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(amount) as total_amount')
        )
        ->whereYear('created_at', now()->year)
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        return response()->json($trends);
    }

    public function getTopContributors()
    {
        $contributors = Member::withSum('contributions', 'amount')
            ->orderByDesc('contributions_sum_amount')
            ->take(5)
            ->get();

        return response()->json($contributors);
    }

    public function getCommitteeMetrics()
    {
        $metrics = Committee::withCount(['members', 'events'])
            ->withSum('events', 'budget')
            ->get();

        return response()->json($metrics);
    }

    public function getEventStats()
    {
        $stats = [
            'total_participants' => Event::withCount('participants')->get()->sum('participants_count'),
            'total_budget' => Event::sum('budget'),
            'average_participants' => Event::withCount('participants')->get()->avg('participants_count'),
            'upcoming_events_count' => Event::where('start_date', '>', now())->count(),
            'past_events_count' => Event::where('end_date', '<', now())->count()
        ];

        return response()->json($stats);
    }

    public function getMemberGrowth()
    {
        $growth = Member::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return response()->json($growth);
    }
} 