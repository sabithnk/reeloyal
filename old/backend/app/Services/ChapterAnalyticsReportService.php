<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ChapterEvent;
use App\Models\ChapterDocument;
use App\Models\ChapterAnnouncement;
use App\Models\ChapterGroupChat;
use Carbon\Carbon;
use PDF;
use Excel;
use Illuminate\Support\Collection;

class ChapterAnalyticsReportService
{
    protected $chapter;
    protected $startDate;
    protected $endDate;

    public function __construct(Chapter $chapter, Carbon $startDate = null, Carbon $endDate = null)
    {
        $this->chapter = $chapter;
        $this->startDate = $startDate ?? now()->subDays(30);
        $this->endDate = $endDate ?? now();
    }

    public function generateReport($type, $format)
    {
        $data = $this->gatherReportData($type);
        return $this->formatReport($data, $format);
    }

    protected function gatherReportData($type)
    {
        switch ($type) {
            case 'performance':
                return $this->gatherPerformanceData();
            case 'members':
                return $this->gatherMemberData();
            case 'events':
                return $this->gatherEventData();
            case 'networking':
                return $this->gatherNetworkingData();
            case 'documents':
                return $this->gatherDocumentData();
            case 'communication':
                return $this->gatherCommunicationData();
            default:
                throw new \InvalidArgumentException('Invalid report type');
        }
    }

    protected function formatReport($data, $format)
    {
        switch ($format) {
            case 'pdf':
                return $this->generatePDF($data);
            case 'excel':
                return $this->generateExcel($data);
            case 'csv':
                return $this->generateCSV($data);
            default:
                throw new \InvalidArgumentException('Invalid report format');
        }
    }

    protected function generatePDF($data)
    {
        $pdf = PDF::loadView('admin.chapters.analytics.reports.pdf', [
            'chapter' => $this->chapter,
            'data' => $data,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate
        ]);

        return $pdf->output();
    }

    protected function generateExcel($data)
    {
        return Excel::create('chapter_analytics_report', function($excel) use ($data) {
            $excel->sheet('Performance', function($sheet) use ($data) {
                $sheet->fromArray($data['performance']);
            });

            $excel->sheet('Members', function($sheet) use ($data) {
                $sheet->fromArray($data['members']);
            });
        })->download('xlsx');
    }

    protected function generateCSV($data)
    {
        $csv = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $csv[] = array_merge([$key], $value);
            } else {
                $csv[] = [$key, $value];
            }
        }

        $output = fopen('php://temp', 'r+');
        foreach ($csv as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    protected function gatherPerformanceData()
    {
        return [
            'member_growth' => $this->calculateMemberGrowth(),
            'retention_rate' => $this->calculateRetentionRate(),
            'event_attendance' => $this->calculateEventAttendance(),
            'document_engagement' => $this->calculateDocumentEngagement(),
            'chat_participation' => $this->calculateChatParticipation()
        ];
    }

    protected function gatherMemberData()
    {
        return [
            'total_members' => $this->chapter->members()->count(),
            'active_members' => $this->getActiveMembers(),
            'member_roles' => $this->getMemberRoles(),
            'engagement_metrics' => $this->getMemberEngagementMetrics()
        ];
    }

    protected function gatherEventData()
    {
        return [
            'total_events' => $this->chapter->events()->count(),
            'event_types' => $this->getEventTypes(),
            'attendance_rates' => $this->getAttendanceRates(),
            'event_feedback' => $this->getEventFeedback()
        ];
    }

    protected function gatherNetworkingData()
    {
        return [
            'total_connections' => $this->getTotalConnections(),
            'connection_types' => $this->getConnectionTypes(),
            'activity_impact' => $this->getActivityImpact()
        ];
    }

    protected function gatherDocumentData()
    {
        return [
            'total_documents' => $this->chapter->documents()->count(),
            'document_types' => $this->getDocumentTypes(),
            'usage_statistics' => $this->getDocumentUsageStats(),
            'content_effectiveness' => $this->getContentEffectiveness()
        ];
    }

    protected function gatherCommunicationData()
    {
        return [
            'total_announcements' => $this->chapter->announcements()->count(),
            'announcement_types' => $this->getAnnouncementTypes(),
            'chat_activity' => $this->getChatActivity(),
            'response_rates' => $this->getResponseRates()
        ];
    }

    protected function calculateMemberGrowth()
    {
        $startCount = $this->chapter->members()
            ->where('created_at', '<', $this->startDate)
            ->count();

        $endCount = $this->chapter->members()
            ->where('created_at', '<=', $this->endDate)
            ->count();

        return [
            'start_count' => $startCount,
            'end_count' => $endCount,
            'growth_rate' => $startCount > 0 ? (($endCount - $startCount) / $startCount) * 100 : 0
        ];
    }

    protected function calculateRetentionRate()
    {
        $totalMembers = $this->chapter->members()->count();
        $activeMembers = $this->chapter->members()
            ->where('last_active_at', '>=', $this->startDate)
            ->count();

        return [
            'total_members' => $totalMembers,
            'active_members' => $activeMembers,
            'retention_rate' => $totalMembers > 0 ? ($activeMembers / $totalMembers) * 100 : 0
        ];
    }

    protected function calculateEventAttendance()
    {
        $events = $this->chapter->events()
            ->whereBetween('start_time', [$this->startDate, $this->endDate])
            ->with('attendees')
            ->get();

        $totalAttendance = $events->sum(function ($event) {
            return $event->attendees->count();
        });

        return [
            'total_events' => $events->count(),
            'total_attendance' => $totalAttendance,
            'average_attendance' => $events->count() > 0 ? $totalAttendance / $events->count() : 0
        ];
    }

    protected function getActiveMembers()
    {
        return $this->chapter->members()
            ->where('last_active_at', '>=', $this->startDate)
            ->with('user')
            ->get()
            ->map(function ($member) {
                return [
                    'id' => $member->id,
                    'name' => $member->user->name,
                    'role' => $member->role,
                    'last_active' => $member->last_active_at
                ];
            });
    }

    protected function getMemberRoles()
    {
        return $this->chapter->members()
            ->select('role')
            ->selectRaw('count(*) as count')
            ->groupBy('role')
            ->get()
            ->pluck('count', 'role')
            ->toArray();
    }

    protected function getMemberEngagementMetrics()
    {
        return [
            'event_participation' => $this->calculateEventParticipation(),
            'document_engagement' => $this->calculateDocumentEngagement(),
            'chat_participation' => $this->calculateChatParticipation()
        ];
    }

    protected function calculateEventParticipation()
    {
        $events = $this->chapter->events()
            ->whereBetween('start_time', [$this->startDate, $this->endDate])
            ->with('attendees')
            ->get();

        $totalMembers = $this->chapter->members()->count();
        $participatingMembers = $events->pluck('attendees')
            ->flatten()
            ->pluck('user_id')
            ->unique()
            ->count();

        return $totalMembers > 0 ? ($participatingMembers / $totalMembers) * 100 : 0;
    }

    protected function calculateDocumentEngagement()
    {
        $documents = $this->chapter->documents()
            ->whereBetween('created_at', [$this->startDate, $this->endDate])
            ->with(['views', 'downloads'])
            ->get();

        $totalMembers = $this->chapter->members()->count();
        $engagedMembers = $documents->pluck(['views', 'downloads'])
            ->flatten()
            ->pluck('user_id')
            ->unique()
            ->count();

        return $totalMembers > 0 ? ($engagedMembers / $totalMembers) * 100 : 0;
    }

    protected function calculateChatParticipation()
    {
        $chats = $this->chapter->groupChats()
            ->whereBetween('created_at', [$this->startDate, $this->endDate])
            ->with('messages')
            ->get();

        $totalMembers = $this->chapter->members()->count();
        $participatingMembers = $chats->pluck('messages')
            ->flatten()
            ->pluck('user_id')
            ->unique()
            ->count();

        return $totalMembers > 0 ? ($participatingMembers / $totalMembers) * 100 : 0;
    }
} 