<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\NotificationHistory;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class BackupReportService
{
    /**
     * Generate backup statistics report
     */
    public function generateStatisticsReport(array $filters = []): array
    {
        $period = $this->getPeriod($filters['period'] ?? '30days');
        
        return [
            'period' => [
                'start' => $period->start->format('Y-m-d H:i:s'),
                'end' => $period->end->format('Y-m-d H:i:s')
            ],
            'overview' => $this->getOverviewStats($period),
            'backups' => $this->getBackupStats($period),
            'schedules' => $this->getScheduleStats($period),
            'storage' => $this->getStorageStats($period),
            'performance' => $this->getPerformanceStats($period),
            'notifications' => $this->getNotificationStats($period)
        ];
    }

    /**
     * Generate performance report
     */
    public function generatePerformanceReport(array $filters = []): array
    {
        $period = $this->getPeriod($filters['period'] ?? '30days');
        
        return [
            'period' => [
                'start' => $period->start->format('Y-m-d H:i:s'),
                'end' => $period->end->format('Y-m-d H:i:s')
            ],
            'backup_duration' => $this->getBackupDurationStats($period),
            'restore_duration' => $this->getRestoreDurationStats($period),
            'verification_duration' => $this->getVerificationDurationStats($period),
            'storage_performance' => $this->getStoragePerformanceStats($period),
            'system_performance' => $this->getSystemPerformanceStats($period)
        ];
    }

    /**
     * Generate storage report
     */
    public function generateStorageReport(array $filters = []): array
    {
        $period = $this->getPeriod($filters['period'] ?? '30days');
        
        return [
            'period' => [
                'start' => $period->start->format('Y-m-d H:i:s'),
                'end' => $period->end->format('Y-m-d H:i:s')
            ],
            'usage' => $this->getStorageUsageStats($period),
            'growth' => $this->getStorageGrowthStats($period),
            'retention' => $this->getRetentionStats($period),
            'components' => $this->getComponentStorageStats($period)
        ];
    }

    /**
     * Generate schedule report
     */
    public function generateScheduleReport(array $filters = []): array
    {
        $period = $this->getPeriod($filters['period'] ?? '30days');
        
        return [
            'period' => [
                'start' => $period->start->format('Y-m-d H:i:s'),
                'end' => $period->end->format('Y-m-d H:i:s')
            ],
            'schedules' => $this->getDetailedScheduleStats($period),
            'compliance' => $this->getComplianceStats($period),
            'reliability' => $this->getReliabilityStats($period)
        ];
    }

    /**
     * Get period based on filter
     */
    protected function getPeriod(string $period): CarbonPeriod
    {
        $end = Carbon::now();
        
        switch ($period) {
            case '7days':
                $start = $end->copy()->subDays(7);
                break;
            case '30days':
                $start = $end->copy()->subDays(30);
                break;
            case '90days':
                $start = $end->copy()->subDays(90);
                break;
            case '1year':
                $start = $end->copy()->subYear();
                break;
            default:
                $start = $end->copy()->subDays(30);
        }

        return CarbonPeriod::create($start, $end);
    }

    /**
     * Get overview statistics
     */
    protected function getOverviewStats(CarbonPeriod $period): array
    {
        $totalBackups = Backup::whereBetween('created_at', [$period->start, $period->end])->count();
        $successfulBackups = Backup::whereBetween('created_at', [$period->start, $period->end])
            ->where('status', 'completed')
            ->count();
        $failedBackups = Backup::whereBetween('created_at', [$period->start, $period->end])
            ->where('status', 'failed')
            ->count();

        return [
            'total_backups' => $totalBackups,
            'successful_backups' => $successfulBackups,
            'failed_backups' => $failedBackups,
            'success_rate' => $totalBackups > 0 ? ($successfulBackups / $totalBackups) * 100 : 0,
            'total_size' => Backup::whereBetween('created_at', [$period->start, $period->end])
                ->sum('size'),
            'average_size' => $totalBackups > 0 ? 
                Backup::whereBetween('created_at', [$period->start, $period->end])
                    ->avg('size') : 0
        ];
    }

    /**
     * Get backup statistics
     */
    protected function getBackupStats(CarbonPeriod $period): array
    {
        $backups = Backup::whereBetween('created_at', [$period->start, $period->end])
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as successful'),
                DB::raw('SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed'),
                DB::raw('SUM(size) as total_size')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'daily_stats' => $backups,
            'type_distribution' => $this->getTypeDistribution($period),
            'status_distribution' => $this->getStatusDistribution($period),
            'size_distribution' => $this->getSizeDistribution($period)
        ];
    }

    /**
     * Get schedule statistics
     */
    protected function getScheduleStats(CarbonPeriod $period): array
    {
        $schedules = BackupSchedule::all();
        $stats = [];

        foreach ($schedules as $schedule) {
            $backups = Backup::where('schedule_id', $schedule->id)
                ->whereBetween('created_at', [$period->start, $period->end])
                ->get();

            $stats[] = [
                'schedule_id' => $schedule->id,
                'schedule_name' => $schedule->name,
                'total_backups' => $backups->count(),
                'successful_backups' => $backups->where('status', 'completed')->count(),
                'failed_backups' => $backups->where('status', 'failed')->count(),
                'compliance_rate' => $this->calculateComplianceRate($schedule, $period),
                'average_size' => $backups->avg('size')
            ];
        }

        return $stats;
    }

    /**
     * Get storage statistics
     */
    protected function getStorageStats(CarbonPeriod $period): array
    {
        $totalSpace = disk_total_space(storage_path('app/backups'));
        $freeSpace = disk_free_space(storage_path('app/backups'));
        $usedSpace = $totalSpace - $freeSpace;

        return [
            'total_space' => $totalSpace,
            'free_space' => $freeSpace,
            'used_space' => $usedSpace,
            'usage_percentage' => ($usedSpace / $totalSpace) * 100,
            'growth_rate' => $this->calculateGrowthRate($period),
            'retention_efficiency' => $this->calculateRetentionEfficiency($period)
        ];
    }

    /**
     * Get performance statistics
     */
    protected function getPerformanceStats(CarbonPeriod $period): array
    {
        $backups = Backup::whereBetween('created_at', [$period->start, $period->end])->get();

        return [
            'average_duration' => $backups->avg('duration'),
            'average_size' => $backups->avg('size'),
            'throughput' => $this->calculateThroughput($backups),
            'success_rate' => $this->calculateSuccessRate($backups),
            'verification_rate' => $this->calculateVerificationRate($backups)
        ];
    }

    /**
     * Get notification statistics
     */
    protected function getNotificationStats(CarbonPeriod $period): array
    {
        $notifications = NotificationHistory::whereBetween('sent_at', [$period->start, $period->end])->get();

        return [
            'total_notifications' => $notifications->count(),
            'successful_notifications' => $notifications->where('status', 'sent')->count(),
            'failed_notifications' => $notifications->where('status', 'failed')->count(),
            'notification_types' => $this->getNotificationTypeDistribution($notifications)
        ];
    }

    /**
     * Calculate compliance rate for a schedule
     */
    protected function calculateComplianceRate(BackupSchedule $schedule, CarbonPeriod $period): float
    {
        $expectedBackups = $this->calculateExpectedBackups($schedule, $period);
        $actualBackups = Backup::where('schedule_id', $schedule->id)
            ->whereBetween('created_at', [$period->start, $period->end])
            ->where('status', 'completed')
            ->count();

        return $expectedBackups > 0 ? ($actualBackups / $expectedBackups) * 100 : 0;
    }

    /**
     * Calculate expected number of backups for a schedule
     */
    protected function calculateExpectedBackups(BackupSchedule $schedule, CarbonPeriod $period): int
    {
        $days = $period->start->diffInDays($period->end);
        
        switch ($schedule->frequency) {
            case 'hourly':
                return $days * 24;
            case 'daily':
                return $days;
            case 'weekly':
                return floor($days / 7);
            case 'monthly':
                return floor($days / 30);
            default:
                return 0;
        }
    }

    /**
     * Calculate storage growth rate
     */
    protected function calculateGrowthRate(CarbonPeriod $period): float
    {
        $startSize = Backup::where('created_at', '<', $period->start)->sum('size');
        $endSize = Backup::where('created_at', '<', $period->end)->sum('size');
        
        return $startSize > 0 ? (($endSize - $startSize) / $startSize) * 100 : 0;
    }

    /**
     * Calculate retention efficiency
     */
    protected function calculateRetentionEfficiency(CarbonPeriod $period): float
    {
        $totalSize = Backup::whereBetween('created_at', [$period->start, $period->end])->sum('size');
        $retainedSize = Backup::whereBetween('created_at', [$period->start, $period->end])
            ->where('status', 'completed')
            ->sum('size');

        return $totalSize > 0 ? ($retainedSize / $totalSize) * 100 : 0;
    }

    /**
     * Calculate backup throughput
     */
    protected function calculateThroughput($backups): float
    {
        $totalSize = $backups->sum('size');
        $totalDuration = $backups->sum('duration');

        return $totalDuration > 0 ? $totalSize / $totalDuration : 0;
    }

    /**
     * Calculate backup success rate
     */
    protected function calculateSuccessRate($backups): float
    {
        $total = $backups->count();
        $successful = $backups->where('status', 'completed')->count();

        return $total > 0 ? ($successful / $total) * 100 : 0;
    }

    /**
     * Calculate verification rate
     */
    protected function calculateVerificationRate($backups): float
    {
        $total = $backups->count();
        $verified = $backups->where('verification_status', 'verified')->count();

        return $total > 0 ? ($verified / $total) * 100 : 0;
    }

    /**
     * Get type distribution
     */
    protected function getTypeDistribution(CarbonPeriod $period): array
    {
        return Backup::whereBetween('created_at', [$period->start, $period->end])
            ->select('type', DB::raw('COUNT(*) as count'))
            ->groupBy('type')
            ->get()
            ->toArray();
    }

    /**
     * Get status distribution
     */
    protected function getStatusDistribution(CarbonPeriod $period): array
    {
        return Backup::whereBetween('created_at', [$period->start, $period->end])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->toArray();
    }

    /**
     * Get size distribution
     */
    protected function getSizeDistribution(CarbonPeriod $period): array
    {
        return Backup::whereBetween('created_at', [$period->start, $period->end])
            ->select(
                DB::raw('FLOOR(size/1024/1024) as size_mb'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('size_mb')
            ->orderBy('size_mb')
            ->get()
            ->toArray();
    }

    /**
     * Get notification type distribution
     */
    protected function getNotificationTypeDistribution($notifications): array
    {
        return $notifications->groupBy('type')
            ->map(function ($group) {
                return $group->count();
            })
            ->toArray();
    }
} 