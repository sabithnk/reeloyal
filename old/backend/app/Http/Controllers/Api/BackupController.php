<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Services\BackupVerificationService;
use App\Services\BackupMonitoringService;
use App\Services\BackupRestoreService;
use App\Models\BackupSchedule;
use App\Services\BackupScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\NotificationPreference;
use App\Services\BackupNotificationService;
use App\Services\BackupReportService;

class BackupController extends Controller
{
    /**
     * Verify a backup
     */
    public function verify($id)
    {
        try {
            $backup = Backup::findOrFail($id);
            $verificationService = app(BackupVerificationService::class);
            $verification = $verificationService->verify($backup);

            return response()->json([
                'success' => true,
                'message' => $verification['is_valid'] ? 'Backup verified successfully' : 'Backup verification failed',
                'data' => $verification
            ]);
        } catch (\Exception $e) {
            Log::error('Error verifying backup: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify backup'
            ], 500);
        }
    }

    /**
     * Get verification report for a backup
     */
    public function verificationReport($id)
    {
        try {
            $backup = Backup::findOrFail($id);
            $verificationService = app(BackupVerificationService::class);
            $report = $verificationService->generateReport($backup);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            Log::error('Error generating verification report: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate verification report'
            ], 500);
        }
    }

    /**
     * Verify all unverified backups
     */
    public function verifyAll()
    {
        try {
            $backups = Backup::unverified()->get();
            $verificationService = app(BackupVerificationService::class);
            $results = [];

            foreach ($backups as $backup) {
                $verification = $verificationService->verify($backup);
                $results[] = [
                    'backup_id' => $backup->id,
                    'backup_name' => $backup->name,
                    'is_valid' => $verification['is_valid']
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Verification completed',
                'data' => $results
            ]);
        } catch (\Exception $e) {
            Log::error('Error verifying all backups: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify all backups'
            ], 500);
        }
    }

    /**
     * Get backup system status
     */
    public function status()
    {
        try {
            $monitoringService = app(BackupMonitoringService::class);
            $status = $monitoringService->monitor();

            return response()->json([
                'success' => true,
                'data' => $status
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get backup status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get monitoring report
     */
    public function monitoringReport()
    {
        try {
            $monitoringService = app(BackupMonitoringService::class);
            $report = $monitoringService->generateReport();

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate monitoring report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restore a backup
     */
    public function restore(Request $request, $id)
    {
        try {
            $backup = Backup::findOrFail($id);
            $options = $request->validate([
                'components' => 'array|in:database,files,config,logs',
                'point_in_time' => 'nullable|date',
                'schedule' => 'nullable|date'
            ]);

            $restoreService = app(BackupRestoreService::class);
            $result = $restoreService->restore($backup, $options);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to restore backup: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get restore history
     */
    public function restoreHistory()
    {
        try {
            $restoreService = app(BackupRestoreService::class);
            $history = $restoreService->getHistory();

            return response()->json([
                'success' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get restore history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get restore status
     */
    public function restoreStatus($id)
    {
        try {
            $restoreService = app(BackupRestoreService::class);
            $status = $restoreService->getStatus($id);

            return response()->json([
                'success' => true,
                'data' => $status
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get restore status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a backup schedule
     */
    public function createSchedule(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'type' => 'required|string',
                'frequency' => 'required|in:hourly,daily,weekly,monthly',
                'time' => 'required|date_format:H:i',
                'retention_days' => 'required|integer|min:1',
                'includes_database' => 'boolean',
                'includes_files' => 'boolean',
                'includes_config' => 'boolean',
                'includes_logs' => 'boolean',
                'is_active' => 'boolean'
            ]);

            $scheduleService = app(BackupScheduleService::class);
            $schedule = $scheduleService->createSchedule($data);

            return response()->json([
                'success' => true,
                'data' => $schedule
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create schedule: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a backup schedule
     */
    public function updateSchedule(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'name' => 'string|max:255',
                'type' => 'string',
                'frequency' => 'in:hourly,daily,weekly,monthly',
                'time' => 'date_format:H:i',
                'retention_days' => 'integer|min:1',
                'includes_database' => 'boolean',
                'includes_files' => 'boolean',
                'includes_config' => 'boolean',
                'includes_logs' => 'boolean',
                'is_active' => 'boolean'
            ]);

            $schedule = BackupSchedule::findOrFail($id);
            $scheduleService = app(BackupScheduleService::class);
            $schedule = $scheduleService->updateSchedule($schedule, $data);

            return response()->json([
                'success' => true,
                'data' => $schedule
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update schedule: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all backup schedules
     */
    public function getSchedules()
    {
        try {
            $scheduleService = app(BackupScheduleService::class);
            $schedules = $scheduleService->getActiveSchedules();

            return response()->json([
                'success' => true,
                'data' => $schedules
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get schedules: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get schedule history
     */
    public function getScheduleHistory($id)
    {
        try {
            $schedule = BackupSchedule::findOrFail($id);
            $scheduleService = app(BackupScheduleService::class);
            $history = $scheduleService->getScheduleHistory($schedule);

            return response()->json([
                'success' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get schedule history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get schedule statistics
     */
    public function getScheduleStats($id)
    {
        try {
            $schedule = BackupSchedule::findOrFail($id);
            $scheduleService = app(BackupScheduleService::class);
            $stats = $scheduleService->getScheduleStats($schedule);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get schedule stats: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create notification preference
     */
    public function createNotificationPreference(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email_address' => 'nullable|email',
                'email_enabled' => 'boolean',
                'webhook_url' => 'nullable|url',
                'webhook_enabled' => 'boolean',
                'notification_types' => 'required|array',
                'is_active' => 'boolean'
            ]);

            $preference = NotificationPreference::create($data);

            return response()->json([
                'success' => true,
                'data' => $preference
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create notification preference: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update notification preference
     */
    public function updateNotificationPreference(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'name' => 'string|max:255',
                'email_address' => 'nullable|email',
                'email_enabled' => 'boolean',
                'webhook_url' => 'nullable|url',
                'webhook_enabled' => 'boolean',
                'notification_types' => 'array',
                'is_active' => 'boolean'
            ]);

            $preference = NotificationPreference::findOrFail($id);
            $preference->update($data);

            return response()->json([
                'success' => true,
                'data' => $preference
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update notification preference: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get notification preferences
     */
    public function getNotificationPreferences()
    {
        try {
            $preferences = NotificationPreference::all();

            return response()->json([
                'success' => true,
                'data' => $preferences
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notification preferences: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get notification history
     */
    public function getNotificationHistory()
    {
        try {
            $notificationService = app(BackupNotificationService::class);
            $history = $notificationService->getNotificationHistory();

            return response()->json([
                'success' => true,
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notification history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get notification statistics
     */
    public function getNotificationStats()
    {
        try {
            $notificationService = app(BackupNotificationService::class);
            $stats = $notificationService->getNotificationStats();

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notification statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get backup statistics report
     */
    public function getStatisticsReport(Request $request)
    {
        try {
            $filters = $request->validate([
                'period' => 'string|in:7days,30days,90days,1year'
            ]);

            $reportService = app(BackupReportService::class);
            $report = $reportService->generateStatisticsReport($filters);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate statistics report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get performance report
     */
    public function getPerformanceReport(Request $request)
    {
        try {
            $filters = $request->validate([
                'period' => 'string|in:7days,30days,90days,1year'
            ]);

            $reportService = app(BackupReportService::class);
            $report = $reportService->generatePerformanceReport($filters);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate performance report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get storage report
     */
    public function getStorageReport(Request $request)
    {
        try {
            $filters = $request->validate([
                'period' => 'string|in:7days,30days,90days,1year'
            ]);

            $reportService = app(BackupReportService::class);
            $report = $reportService->generateStorageReport($filters);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate storage report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get schedule report
     */
    public function getScheduleReport(Request $request)
    {
        try {
            $filters = $request->validate([
                'period' => 'string|in:7days,30days,90days,1year'
            ]);

            $reportService = app(BackupReportService::class);
            $report = $reportService->generateScheduleReport($filters);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate schedule report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export report
     */
    public function exportReport(Request $request)
    {
        try {
            $data = $request->validate([
                'report_type' => 'required|string|in:statistics,performance,storage,schedule',
                'format' => 'required|string|in:pdf,csv,json',
                'period' => 'string|in:7days,30days,90days,1year'
            ]);

            $reportService = app(BackupReportService::class);
            $method = 'generate' . ucfirst($data['report_type']) . 'Report';
            $report = $reportService->$method($data);

            return $this->exportReportData($report, $data['format']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export report data in specified format
     */
    protected function exportReportData(array $data, string $format)
    {
        switch ($format) {
            case 'pdf':
                return $this->exportToPdf($data);
            case 'csv':
                return $this->exportToCsv($data);
            case 'json':
                return response()->json([
                    'success' => true,
                    'data' => $data
                ]);
            default:
                throw new \Exception('Unsupported export format');
        }
    }

    /**
     * Export data to PDF
     */
    protected function exportToPdf(array $data)
    {
        // Implementation for PDF export
        // This would typically use a PDF library like TCPDF or DomPDF
        throw new \Exception('PDF export not implemented');
    }

    /**
     * Export data to CSV
     */
    protected function exportToCsv(array $data)
    {
        // Implementation for CSV export
        // This would typically use a CSV library or custom implementation
        throw new \Exception('CSV export not implemented');
    }
} 