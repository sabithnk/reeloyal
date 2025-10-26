<?php

namespace App\Services;

use App\Models\AnalyticsSummary;
use App\Models\Chapter;
use App\Models\Region;
use App\Models\Business;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    protected $userService;
    protected $businessService;
    protected $chapterService;
    protected $walletService;
    protected $referralService;
    protected $gamificationService;

    public function __construct(
        UserService $userService,
        BusinessService $businessService,
        ChapterService $chapterService,
        WalletService $walletService,
        ReferralService $referralService,
        GamificationService $gamificationService
    ) {
        $this->userService = $userService;
        $this->businessService = $businessService;
        $this->chapterService = $chapterService;
        $this->walletService = $walletService;
        $this->referralService = $referralService;
        $this->gamificationService = $gamificationService;
    }

    public function getChapterPerformanceReport(array $parameters = []): array
    {
        $chapterId = $parameters['chapter_id'] ?? null;
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('chapter_performance', 'chapter', $chapterId);
        
        if (!$summary) {
            $metrics = $this->calculateChapterMetrics($chapterId, $dateRange);
            $summary = AnalyticsSummary::storeSummary('chapter_performance', 'chapter', $chapterId, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getRegionalOverviewReport(array $parameters = []): array
    {
        $regionId = $parameters['region_id'] ?? null;
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('regional_overview', 'region', $regionId);
        
        if (!$summary) {
            $metrics = $this->calculateRegionalMetrics($regionId, $dateRange);
            $summary = AnalyticsSummary::storeSummary('regional_overview', 'region', $regionId, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getSystemOverviewReport(array $parameters = []): array
    {
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('system_overview', 'system', null);
        
        if (!$summary) {
            $metrics = $this->calculateSystemMetrics($dateRange);
            $summary = AnalyticsSummary::storeSummary('system_overview', 'system', null, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getBusinessSalesReport(array $parameters = []): array
    {
        $businessId = $parameters['business_id'] ?? null;
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('business_sales', 'business', $businessId);
        
        if (!$summary) {
            $metrics = $this->calculateBusinessMetrics($businessId, $dateRange);
            $summary = AnalyticsSummary::storeSummary('business_sales', 'business', $businessId, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getReferralSummaryReport(array $parameters = []): array
    {
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('referral_summary', 'system', null);
        
        if (!$summary) {
            $metrics = $this->calculateReferralMetrics($dateRange);
            $summary = AnalyticsSummary::storeSummary('referral_summary', 'system', null, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getWalletActivityReport(array $parameters = []): array
    {
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('wallet_activity', 'system', null);
        
        if (!$summary) {
            $metrics = $this->calculateWalletMetrics($dateRange);
            $summary = AnalyticsSummary::storeSummary('wallet_activity', 'system', null, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getLuckyDrawAnalysisReport(array $parameters = []): array
    {
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('lucky_draw', 'system', null);
        
        if (!$summary) {
            $metrics = $this->calculateLuckyDrawMetrics($dateRange);
            $summary = AnalyticsSummary::storeSummary('lucky_draw', 'system', null, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    public function getServiceProviderPerformanceReport(array $parameters = []): array
    {
        $businessId = $parameters['business_id'] ?? null;
        $dateRange = $parameters['date_range'] ?? 'last_30_days';

        $summary = AnalyticsSummary::getLatestSummary('service_provider', 'business', $businessId);
        
        if (!$summary) {
            $metrics = $this->calculateServiceProviderMetrics($businessId, $dateRange);
            $summary = AnalyticsSummary::storeSummary('service_provider', 'business', $businessId, 'daily', $metrics);
        }

        return [
            'metrics' => $summary->metrics,
            'calculated_at' => $summary->calculated_at,
        ];
    }

    protected function calculateChapterMetrics(?int $chapterId, string $dateRange): array
    {
        $query = Chapter::query();
        
        if ($chapterId) {
            $query->where('id', $chapterId);
        }

        $chapters = $query->get();

        return $chapters->map(function ($chapter) use ($dateRange) {
            return [
                'chapter_id' => $chapter->id,
                'name' => $chapter->name,
                'total_members' => $this->chapterService->getTotalMembers($chapter),
                'active_members' => $this->chapterService->getActiveMembers($chapter),
                'attendance_rate' => $this->chapterService->getAttendanceRate($chapter, $dateRange),
                'conversion_rate' => $this->chapterService->getConversionRate($chapter, $dateRange),
                'referral_quality' => $this->chapterService->getReferralQualityScore($chapter, $dateRange),
                'top_performers' => $this->chapterService->getTopPerformers($chapter, $dateRange),
                'low_performers' => $this->chapterService->getLowPerformers($chapter, $dateRange),
            ];
        })->toArray();
    }

    protected function calculateRegionalMetrics(?int $regionId, string $dateRange): array
    {
        $query = Region::query();
        
        if ($regionId) {
            $query->where('id', $regionId);
        }

        $regions = $query->get();

        return $regions->map(function ($region) use ($dateRange) {
            return [
                'region_id' => $region->id,
                'name' => $region->name,
                'total_chapters' => $region->chapters->count(),
                'total_members' => $this->chapterService->getTotalMembersInRegion($region),
                'active_members' => $this->chapterService->getActiveMembersInRegion($region),
                'average_attendance' => $this->chapterService->getAverageAttendanceInRegion($region, $dateRange),
                'average_conversion' => $this->chapterService->getAverageConversionInRegion($region, $dateRange),
                'chapter_performance' => $this->chapterService->getChapterPerformanceInRegion($region, $dateRange),
            ];
        })->toArray();
    }

    protected function calculateSystemMetrics(string $dateRange): array
    {
        return [
            'total_users' => $this->userService->getTotalUsers(),
            'active_users' => $this->userService->getActiveUsers($dateRange),
            'total_businesses' => $this->businessService->getTotalBusinesses(),
            'active_businesses' => $this->businessService->getActiveBusinesses($dateRange),
            'total_chapters' => Chapter::count(),
            'active_chapters' => $this->chapterService->getActiveChapters($dateRange),
            'total_regions' => Region::count(),
            'total_transactions' => $this->walletService->getTotalTransactions($dateRange),
            'total_referrals' => $this->referralService->getTotalReferrals($dateRange),
            'total_points_issued' => $this->gamificationService->getTotalPointsIssued($dateRange),
            'total_points_redeemed' => $this->gamificationService->getTotalPointsRedeemed($dateRange),
        ];
    }

    protected function calculateBusinessMetrics(?int $businessId, string $dateRange): array
    {
        $query = Business::query();
        
        if ($businessId) {
            $query->where('id', $businessId);
        }

        $businesses = $query->get();

        return $businesses->map(function ($business) use ($dateRange) {
            return [
                'business_id' => $business->id,
                'name' => $business->name,
                'total_sales' => $this->businessService->getTotalSales($business, $dateRange),
                'total_orders' => $this->businessService->getTotalOrders($business, $dateRange),
                'average_order_value' => $this->businessService->getAverageOrderValue($business, $dateRange),
                'points_issued' => $this->businessService->getPointsIssued($business, $dateRange),
                'points_redeemed' => $this->businessService->getPointsRedeemed($business, $dateRange),
                'referral_earnings' => $this->businessService->getReferralEarnings($business, $dateRange),
                'commission_paid' => $this->businessService->getCommissionPaid($business, $dateRange),
            ];
        })->toArray();
    }

    protected function calculateReferralMetrics(string $dateRange): array
    {
        return [
            'total_referrals' => $this->referralService->getTotalReferrals($dateRange),
            'active_referrers' => $this->referralService->getActiveReferrers($dateRange),
            'conversion_rate' => $this->referralService->getConversionRate($dateRange),
            'average_commission' => $this->referralService->getAverageCommission($dateRange),
            'total_commission_paid' => $this->referralService->getTotalCommissionPaid($dateRange),
            'referral_tree_stats' => $this->referralService->getReferralTreeStats($dateRange),
            'skipped_commissions' => $this->referralService->getSkippedCommissions($dateRange),
        ];
    }

    protected function calculateWalletMetrics(string $dateRange): array
    {
        return [
            'total_transactions' => $this->walletService->getTotalTransactions($dateRange),
            'transaction_volume' => $this->walletService->getTransactionVolume($dateRange),
            'average_transaction' => $this->walletService->getAverageTransaction($dateRange),
            'wallet_balances' => $this->walletService->getWalletBalances(),
            'payout_history' => $this->walletService->getPayoutHistory($dateRange),
            'transaction_types' => $this->walletService->getTransactionTypes($dateRange),
        ];
    }

    protected function calculateLuckyDrawMetrics(string $dateRange): array
    {
        return [
            'total_tickets' => $this->gamificationService->getTotalLuckyDrawTickets($dateRange),
            'total_draws' => $this->gamificationService->getTotalLuckyDraws($dateRange),
            'total_winners' => $this->gamificationService->getTotalLuckyDrawWinners($dateRange),
            'ticket_sources' => $this->gamificationService->getLuckyDrawTicketSources($dateRange),
            'winner_history' => $this->gamificationService->getLuckyDrawWinnerHistory($dateRange),
        ];
    }

    protected function calculateServiceProviderMetrics(?int $businessId, string $dateRange): array
    {
        $query = Business::query()->where('is_service_provider', true);
        
        if ($businessId) {
            $query->where('id', $businessId);
        }

        $providers = $query->get();

        return $providers->map(function ($provider) use ($dateRange) {
            return [
                'business_id' => $provider->id,
                'name' => $provider->name,
                'total_sales' => $this->businessService->getTotalSales($provider, $dateRange),
                'average_rating' => $this->businessService->getAverageRating($provider),
                'total_complaints' => $this->businessService->getTotalComplaints($provider, $dateRange),
                'commission_paid' => $this->businessService->getCommissionPaid($provider, $dateRange),
                'service_categories' => $this->businessService->getServiceCategories($provider),
                'performance_metrics' => $this->businessService->getPerformanceMetrics($provider, $dateRange),
            ];
        })->toArray();
    }
} 