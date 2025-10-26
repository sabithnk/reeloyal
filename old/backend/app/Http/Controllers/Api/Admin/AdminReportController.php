<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportingService;
use App\Services\AnalyticsService;
use App\Services\ReportBuilderService;
use App\Services\SystemMonitoringService;
use App\Models\ReportTemplate;
use App\Models\ReportExport;
use App\Models\Chapter;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminReportController extends Controller
{
    protected $reportingService;
    protected $analyticsService;
    protected $reportBuilderService;
    protected $systemMonitoringService;

    public function __construct(
        ReportingService $reportingService,
        AnalyticsService $analyticsService,
        ReportBuilderService $reportBuilderService,
        SystemMonitoringService $systemMonitoringService
    ) {
        $this->reportingService = $reportingService;
        $this->analyticsService = $analyticsService;
        $this->reportBuilderService = $reportBuilderService;
        $this->systemMonitoringService = $systemMonitoringService;
    }

    /**
     * Get all report templates
     */
    public function getReportTemplates(Request $request): JsonResponse
    {
        $templates = $this->reportingService->getReportTemplates();

        return response()->json([
            'status' => 'success',
            'data' => $templates
        ]);
    }

    /**
     * Create a new report template
     */
    public function createReportTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|string|in:standard,custom',
            'parameters' => 'required|array',
            'schedule' => 'nullable|array',
        ]);

        $template = $this->reportingService->createReportTemplate($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Report template created successfully',
            'data' => $template
        ]);
    }

    /**
     * Update a report template
     */
    public function updateReportTemplate(Request $request, ReportTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|string|in:standard,custom',
            'parameters' => 'required|array',
            'schedule' => 'nullable|array',
        ]);

        $template = $this->reportingService->updateReportTemplate($template, $validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Report template updated successfully',
            'data' => $template
        ]);
    }

    /**
     * Delete a report template
     */
    public function deleteReportTemplate(ReportTemplate $template): JsonResponse
    {
        $this->reportingService->deleteReportTemplate($template);

        return response()->json([
            'status' => 'success',
            'message' => 'Report template deleted successfully'
        ]);
    }

    /**
     * Generate a report
     */
    public function generateReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'template_id' => 'required|exists:report_templates,id',
            'parameters' => 'required|array',
            'format' => 'required|string|in:csv,excel,pdf',
        ]);

        $report = $this->reportingService->generateReport($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Report generation started',
            'data' => $report
        ]);
    }

    /**
     * Get report export status
     */
    public function getReportExportStatus(ReportExport $export): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $export
        ]);
    }

    /**
     * Download report export
     */
    public function downloadReportExport(ReportExport $export): JsonResponse
    {
        $downloadUrl = $this->reportingService->getReportDownloadUrl($export);

        return response()->json([
            'status' => 'success',
            'data' => [
                'download_url' => $downloadUrl
            ]
        ]);
    }

    /**
     * Get chapter performance report
     */
    public function getChapterPerformanceReport(Request $request, Chapter $chapter): JsonResponse
    {
        $data = $this->analyticsService->getChapterPerformanceReport($chapter);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get regional overview report
     */
    public function getRegionalOverviewReport(Request $request, Region $region): JsonResponse
    {
        $data = $this->analyticsService->getRegionalOverviewReport($region);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get engagement metrics report
     */
    public function getEngagementMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getEngagementMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get retention metrics report
     */
    public function getRetentionMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getRetentionMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get growth metrics report
     */
    public function getGrowthMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getGrowthMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get financial metrics report
     */
    public function getFinancialMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getFinancialMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get event metrics report
     */
    public function getEventMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getEventMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get resource library metrics report
     */
    public function getResourceLibraryMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getResourceLibraryMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get search metrics report
     */
    public function getSearchMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getSearchMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get system health metrics report
     */
    public function getSystemHealthMetricsReport(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getSystemHealthMetricsReport();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get server metrics
     */
    public function getServerMetrics(): JsonResponse
    {
        $metrics = $this->systemMonitoringService->getServerMetrics();

        return response()->json([
            'status' => 'success',
            'data' => $metrics
        ]);
    }

    /**
     * Get database metrics
     */
    public function getDatabaseMetrics(): JsonResponse
    {
        $metrics = $this->systemMonitoringService->getDatabaseMetrics();

        return response()->json([
            'status' => 'success',
            'data' => $metrics
        ]);
    }

    /**
     * Get queue metrics
     */
    public function getQueueMetrics(): JsonResponse
    {
        $metrics = $this->systemMonitoringService->getQueueMetrics();

        return response()->json([
            'status' => 'success',
            'data' => $metrics
        ]);
    }

    /**
     * Get API metrics
     */
    public function getApiMetrics(): JsonResponse
    {
        $metrics = $this->systemMonitoringService->getApiMetrics();

        return response()->json([
            'status' => 'success',
            'data' => $metrics
        ]);
    }

    /**
     * Get audit logs
     */
    public function getAuditLogs(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'action' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $logs = $this->systemMonitoringService->getAuditLogs($filters);

        return response()->json([
            'status' => 'success',
            'data' => $logs
        ]);
    }
} 