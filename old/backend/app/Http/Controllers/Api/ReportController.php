<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\ReportingService;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    protected $reportService;
    protected $reportingService;
    protected $analyticsService;

    public function __construct(
        ReportService $reportService,
        ReportingService $reportingService,
        AnalyticsService $analyticsService
    ) {
        $this->reportService = $reportService;
        $this->reportingService = $reportingService;
        $this->analyticsService = $analyticsService;
    }

    public function index(Request $request)
    {
        $query = Report::query();

        if ($request->has('type')) {
            $query->byType($request->type);
        }

        if ($request->has('search')) {
            $query->search($request->search);
        }

        $reports = $query->with(['chapter', 'creator', 'updater'])
            ->latest()
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:member_stats,event_stats,financial_stats,attendance_stats,custom',
            'parameters' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $report = $this->reportService->create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Report created successfully',
            'data' => $report
        ]);
    }

    public function show(Report $report)
    {
        $report->load(['chapter', 'creator', 'updater']);

        return response()->json([
            'status' => 'success',
            'data' => $report
        ]);
    }

    public function update(Request $request, Report $report)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:member_stats,event_stats,financial_stats,attendance_stats,custom',
            'parameters' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $report = $this->reportService->update($report, $request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Report updated successfully',
            'data' => $report
        ]);
    }

    public function destroy(Report $report)
    {
        $this->reportService->delete($report);

        return response()->json([
            'status' => 'success',
            'message' => 'Report deleted successfully'
        ]);
    }

    public function generate(Report $report)
    {
        $report = $this->reportService->generateReport($report);

        return response()->json([
            'status' => 'success',
            'message' => 'Report generated successfully',
            'data' => $report
        ]);
    }

    public function getByChapter($chapterId)
    {
        $reports = $this->reportService->getByChapter($chapterId);

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ]);
    }

    public function getByType($type)
    {
        $reports = $this->reportService->getByType($type);

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $reports = $this->reportService->search($request->query);

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ]);
    }

    /**
     * Get user's personal dashboard data
     */
    public function getPersonalDashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getPersonalDashboardData($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's loyalty points history
     */
    public function getLoyaltyPointsHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getLoyaltyPointsHistory($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's event participation history
     */
    public function getEventParticipationHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getEventParticipationHistory($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's resource library progress
     */
    public function getResourceLibraryProgress(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getResourceLibraryProgress($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's chapter performance
     */
    public function getChapterPerformance(Request $request): JsonResponse
    {
        $user = $request->user();
        $chapter = $user->chapter;
        $data = $this->analyticsService->getChapterPerformanceReport($chapter);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's regional overview
     */
    public function getRegionalOverview(Request $request): JsonResponse
    {
        $user = $request->user();
        $region = $user->chapter->region;
        $data = $this->analyticsService->getRegionalOverviewReport($region);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's engagement metrics
     */
    public function getEngagementMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getEngagementMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's retention metrics
     */
    public function getRetentionMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getRetentionMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's growth metrics
     */
    public function getGrowthMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getGrowthMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's financial metrics
     */
    public function getFinancialMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getFinancialMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's event metrics
     */
    public function getEventMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getEventMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's resource library metrics
     */
    public function getResourceLibraryMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getResourceLibraryMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's search metrics
     */
    public function getSearchMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getSearchMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Get user's system health metrics
     */
    public function getSystemHealthMetrics(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->analyticsService->getSystemHealthMetricsReport($user);

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }
} 