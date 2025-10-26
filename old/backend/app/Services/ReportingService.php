<?php

namespace App\Services;

use App\Models\ReportTemplate;
use App\Models\ReportExport;
use App\Models\AnalyticsSummary;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;

class ReportingService
{
    protected $analyticsService;
    protected $reportBuilderService;
    protected $systemMonitoringService;

    public function __construct(
        AnalyticsService $analyticsService,
        ReportBuilderService $reportBuilderService,
        SystemMonitoringService $systemMonitoringService
    ) {
        $this->analyticsService = $analyticsService;
        $this->reportBuilderService = $reportBuilderService;
        $this->systemMonitoringService = $systemMonitoringService;
    }

    public function generateStandardReport(string $reportType, array $parameters = []): array
    {
        return match ($reportType) {
            'chapter-performance' => $this->analyticsService->getChapterPerformanceReport($parameters),
            'regional-overview' => $this->analyticsService->getRegionalOverviewReport($parameters),
            'system-overview' => $this->analyticsService->getSystemOverviewReport($parameters),
            'business-sales' => $this->analyticsService->getBusinessSalesReport($parameters),
            'referral-summary' => $this->analyticsService->getReferralSummaryReport($parameters),
            'wallet-activity' => $this->analyticsService->getWalletActivityReport($parameters),
            'lucky-draw-analysis' => $this->analyticsService->getLuckyDrawAnalysisReport($parameters),
            'service-provider-performance' => $this->analyticsService->getServiceProviderPerformanceReport($parameters),
            default => throw new \InvalidArgumentException("Unknown report type: {$reportType}"),
        };
    }

    public function generateCustomReport(ReportTemplate $template, array $parameters = []): ReportExport
    {
        $export = ReportExport::create([
            'report_template_id' => $template->id,
            'requested_by' => auth()->id(),
            'status' => 'pending',
            'file_format' => $parameters['format'] ?? 'csv',
            'parameters' => $parameters,
        ]);

        Queue::push(new GenerateCustomReportJob($export));

        return $export;
    }

    public function scheduleReport(ReportTemplate $template, array $scheduleConfig): void
    {
        $template->update([
            'schedule_frequency' => $scheduleConfig['frequency'],
            'schedule_recipients' => $scheduleConfig['recipients'],
        ]);

        // Schedule the report generation job
        Queue::push(new ScheduleReportJob($template));
    }

    public function getExportStatus(ReportExport $export): array
    {
        return [
            'status' => $export->status,
            'completed_at' => $export->completed_at,
            'error_message' => $export->error_message,
            'download_url' => $export->isCompleted() ? $this->getDownloadUrl($export) : null,
        ];
    }

    public function getDownloadUrl(ReportExport $export): string
    {
        return Storage::temporaryUrl(
            $export->file_path,
            now()->addMinutes(5)
        );
    }

    public function getSystemHealthMetrics(): array
    {
        return [
            'server' => $this->systemMonitoringService->getServerMetrics(),
            'database' => $this->systemMonitoringService->getDatabaseMetrics(),
            'queue' => $this->systemMonitoringService->getQueueMetrics(),
            'api' => $this->systemMonitoringService->getApiMetrics(),
        ];
    }

    public function getAuditLogs(array $filters = []): Collection
    {
        return $this->systemMonitoringService->getAuditLogs($filters);
    }

    protected function getDownloadUrl(ReportExport $export): string
    {
        return Storage::temporaryUrl(
            $export->file_path,
            now()->addMinutes(5)
        );
    }
} 