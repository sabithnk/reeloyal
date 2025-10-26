<?php

namespace App\Services;

use App\Models\Report;
use App\Models\Chapter;
use App\Models\User;
use App\Models\Event;
use App\Models\Document;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class ReportService extends BaseService
{
    public function create(array $data)
    {
        $data['uuid'] = (string) Str::uuid();
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        return Report::create($data);
    }

    public function update(Report $report, array $data)
    {
        $data['updated_by'] = Auth::id();
        $report->update($data);

        return $report;
    }

    public function delete(Report $report)
    {
        return $report->delete();
    }

    public function generateReport(Report $report)
    {
        $chapter = $report->chapter;
        $data = match($report->type) {
            'member_stats' => $this->generateMemberStats($chapter),
            'event_stats' => $this->generateEventStats($chapter),
            'financial_stats' => $this->generateFinancialStats($chapter),
            'attendance_stats' => $this->generateAttendanceStats($chapter),
            'custom' => $this->generateCustomReport($report),
            default => []
        };

        $report->update([
            'data' => $data,
            'generated_at' => now(),
            'updated_by' => Auth::id()
        ]);

        return $report;
    }

    protected function generateMemberStats(Chapter $chapter)
    {
        $members = $chapter->members;
        $activeMembers = $members->where('status', 'active');
        $newMembers = $members->where('created_at', '>=', now()->subDays(30));

        return [
            'total_members' => $members->count(),
            'active_members' => $activeMembers->count(),
            'new_members' => $newMembers->count(),
            'demographics' => [
                'gender' => [
                    'male' => $members->where('gender', 'male')->count(),
                    'female' => $members->where('gender', 'female')->count(),
                    'other' => $members->where('gender', 'other')->count()
                ],
                'age_groups' => [
                    '18-24' => $members->whereBetween('age', [18, 24])->count(),
                    '25-34' => $members->whereBetween('age', [25, 34])->count(),
                    '35-44' => $members->whereBetween('age', [35, 44])->count(),
                    '45-54' => $members->whereBetween('age', [45, 54])->count(),
                    '55+' => $members->where('age', '>=', 55)->count()
                ]
            ]
        ];
    }

    protected function generateEventStats(Chapter $chapter)
    {
        $events = $chapter->events;
        $upcomingEvents = $events->where('start_date', '>', now());
        $pastEvents = $events->where('end_date', '<', now());

        return [
            'total_events' => $events->count(),
            'upcoming_events' => $upcomingEvents->count(),
            'past_events' => $pastEvents->count(),
            'average_attendance' => $events->avg('attendance_count'),
            'event_types' => $events->groupBy('type')
                ->map(fn($group) => $group->count())
                ->toArray()
        ];
    }

    protected function generateFinancialStats(Chapter $chapter)
    {
        $transactions = $chapter->transactions;
        $revenue = $transactions->where('type', 'income')->sum('amount');
        $expenses = $transactions->where('type', 'expense')->sum('amount');

        return [
            'total_revenue' => $revenue,
            'total_expenses' => $expenses,
            'net_balance' => $revenue - $expenses,
            'revenue_by_category' => $transactions->where('type', 'income')
                ->groupBy('category')
                ->map(fn($group) => $group->sum('amount'))
                ->toArray(),
            'monthly_trends' => $transactions->groupBy(fn($t) => $t->created_at->format('Y-m'))
                ->map(fn($group) => [
                    'revenue' => $group->where('type', 'income')->sum('amount'),
                    'expenses' => $group->where('type', 'expense')->sum('amount')
                ])
                ->toArray()
        ];
    }

    protected function generateAttendanceStats(Chapter $chapter)
    {
        $events = $chapter->events;
        $attendances = $events->flatMap->attendances;

        return [
            'total_attendance' => $attendances->count(),
            'average_attendance_per_event' => $events->avg('attendance_count'),
            'attendance_trends' => $events->groupBy(fn($e) => $e->start_date->format('Y-m'))
                ->map(fn($group) => $group->sum('attendance_count'))
                ->toArray()
        ];
    }

    protected function generateCustomReport(Report $report)
    {
        $chapter = $report->chapter;
        $parameters = $report->parameters;
        $data = [];

        if (isset($parameters['metrics'])) {
            foreach ($parameters['metrics'] as $metric) {
                $data[$metric] = match($metric) {
                    'total_members' => $chapter->members->count(),
                    'active_members' => $chapter->members->where('status', 'active')->count(),
                    'new_members' => $chapter->members->where('created_at', '>=', now()->subDays(30))->count(),
                    'total_events' => $chapter->events->count(),
                    'total_revenue' => $chapter->transactions->where('type', 'income')->sum('amount'),
                    'total_expenses' => $chapter->transactions->where('type', 'expense')->sum('amount'),
                    default => null
                };
            }
        }

        if (isset($parameters['date_range'])) {
            $data['date_range'] = $parameters['date_range'];
        }

        return $data;
    }

    public function getByChapter($chapterId)
    {
        return Report::byChapter($chapterId)->latest()->get();
    }

    public function getByType($type)
    {
        return Report::byType($type)->latest()->get();
    }

    public function search($query)
    {
        return Report::search($query)->latest()->get();
    }
} 