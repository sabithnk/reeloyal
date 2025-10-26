<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Business;
use App\Models\Chapter;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\ReferralTree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends BaseController
{
    /**
     * Get real-time dashboard overview.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function overview(Request $request)
    {
        try {
            $dateRange = $this->getDateRange($request);
            
            $overview = [
                'revenue' => $this->getRevenueMetrics($dateRange),
                'users' => $this->getUserMetrics($dateRange),
                'transactions' => $this->getTransactionMetrics($dateRange),
                'referrals' => $this->getReferralMetrics($dateRange),
                'chapters' => $this->getChapterMetrics($dateRange),
            ];

            return $this->sendResponse($overview, 'Dashboard overview retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving dashboard overview: ' . $e->getMessage());
        }
    }

    /**
     * Get revenue analytics.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function revenue(Request $request)
    {
        try {
            $dateRange = $this->getDateRange($request);
            
            $revenue = [
                'total' => $this->getTotalRevenue($dateRange),
                'by_type' => $this->getRevenueByType($dateRange),
                'trend' => $this->getRevenueTrend($dateRange),
                'projections' => $this->getRevenueProjections($dateRange),
            ];

            return $this->sendResponse($revenue, 'Revenue analytics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving revenue analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get user analytics.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function users(Request $request)
    {
        try {
            $dateRange = $this->getDateRange($request);
            
            $users = [
                'total' => $this->getTotalUsers($dateRange),
                'growth' => $this->getUserGrowth($dateRange),
                'activity' => $this->getUserActivity($dateRange),
                'retention' => $this->getUserRetention($dateRange),
            ];

            return $this->sendResponse($users, 'User analytics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving user analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get transaction analytics.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function transactions(Request $request)
    {
        try {
            $dateRange = $this->getDateRange($request);
            
            $transactions = [
                'total' => $this->getTotalTransactions($dateRange),
                'by_type' => $this->getTransactionsByType($dateRange),
                'trend' => $this->getTransactionTrend($dateRange),
                'average_value' => $this->getAverageTransactionValue($dateRange),
            ];

            return $this->sendResponse($transactions, 'Transaction analytics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving transaction analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get performance metrics.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function performance(Request $request)
    {
        try {
            $dateRange = $this->getDateRange($request);
            
            $performance = [
                'system' => $this->getSystemPerformance(),
                'business' => $this->getBusinessPerformance($dateRange),
                'chapter' => $this->getChapterPerformance($dateRange),
                'referral' => $this->getReferralPerformance($dateRange),
            ];

            return $this->sendResponse($performance, 'Performance metrics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving performance metrics: ' . $e->getMessage());
        }
    }

    /**
     * Get date range from request or default to last 30 days.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    private function getDateRange(Request $request)
    {
        $endDate = $request->get('end_date', Carbon::now());
        $startDate = $request->get('start_date', Carbon::now()->subDays(30));

        return [
            'start' => Carbon::parse($startDate),
            'end' => Carbon::parse($endDate),
        ];
    }

    /**
     * Get revenue metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getRevenueMetrics($dateRange)
    {
        return [
            'total' => Transaction::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->where('type', 'credit')
                ->sum('amount'),
            'today' => Transaction::whereDate('created_at', today())
                ->where('type', 'credit')
                ->sum('amount'),
            'growth' => $this->calculateGrowth(
                Transaction::whereDate('created_at', Carbon::yesterday())
                    ->where('type', 'credit')
                    ->sum('amount'),
                Transaction::whereDate('created_at', today())
                    ->where('type', 'credit')
                    ->sum('amount')
            ),
        ];
    }

    /**
     * Get user metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getUserMetrics($dateRange)
    {
        return [
            'total' => User::count(),
            'active' => User::where('status', 'active')->count(),
            'new' => User::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
            'growth' => $this->calculateGrowth(
                User::whereDate('created_at', Carbon::yesterday())->count(),
                User::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Get transaction metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getTransactionMetrics($dateRange)
    {
        return [
            'total' => Transaction::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
            'today' => Transaction::whereDate('created_at', today())->count(),
            'average_value' => Transaction::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->avg('amount'),
            'growth' => $this->calculateGrowth(
                Transaction::whereDate('created_at', Carbon::yesterday())->count(),
                Transaction::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Get referral metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getReferralMetrics($dateRange)
    {
        return [
            'total' => ReferralTree::count(),
            'active' => ReferralTree::where('status', 'active')->count(),
            'new' => ReferralTree::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
            'growth' => $this->calculateGrowth(
                ReferralTree::whereDate('created_at', Carbon::yesterday())->count(),
                ReferralTree::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Get chapter metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getChapterMetrics($dateRange)
    {
        return [
            'total' => Chapter::count(),
            'active' => Chapter::where('status', 'active')->count(),
            'new' => Chapter::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
            'growth' => $this->calculateGrowth(
                Chapter::whereDate('created_at', Carbon::yesterday())->count(),
                Chapter::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Calculate growth percentage.
     *
     * @param  float  $previous
     * @param  float  $current
     * @return float
     */
    private function calculateGrowth($previous, $current)
    {
        if ($previous === 0) {
            return $current > 0 ? 100 : 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    /**
     * Get system performance metrics.
     *
     * @return array
     */
    private function getSystemPerformance()
    {
        return [
            'response_time' => $this->getAverageResponseTime(),
            'error_rate' => $this->getErrorRate(),
            'uptime' => $this->getUptimePercentage(),
            'active_sessions' => $this->getActiveSessions(),
        ];
    }

    /**
     * Get business performance metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getBusinessPerformance($dateRange)
    {
        return [
            'total_revenue' => Business::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->sum('total_revenue'),
            'active_businesses' => Business::where('status', 'active')->count(),
            'average_revenue' => Business::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->avg('total_revenue'),
            'growth' => $this->calculateGrowth(
                Business::whereDate('created_at', Carbon::yesterday())->count(),
                Business::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Get chapter performance metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getChapterPerformance($dateRange)
    {
        return [
            'total_members' => ChapterMember::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count(),
            'active_chapters' => Chapter::where('status', 'active')->count(),
            'average_members' => ChapterMember::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->avg('id'),
            'growth' => $this->calculateGrowth(
                ChapterMember::whereDate('created_at', Carbon::yesterday())->count(),
                ChapterMember::whereDate('created_at', today())->count()
            ),
        ];
    }

    /**
     * Get referral performance metrics.
     *
     * @param  array  $dateRange
     * @return array
     */
    private function getReferralPerformance($dateRange)
    {
        return [
            'total_commission' => Transaction::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->where('type', 'referral_commission')
                ->sum('amount'),
            'active_referrers' => ReferralTree::where('status', 'active')->count(),
            'average_commission' => Transaction::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->where('type', 'referral_commission')
                ->avg('amount'),
            'growth' => $this->calculateGrowth(
                Transaction::whereDate('created_at', Carbon::yesterday())
                    ->where('type', 'referral_commission')
                    ->sum('amount'),
                Transaction::whereDate('created_at', today())
                    ->where('type', 'referral_commission')
                    ->sum('amount')
            ),
        ];
    }

    /**
     * Get average response time.
     *
     * @return float
     */
    private function getAverageResponseTime()
    {
        // Implement actual response time calculation
        return 0.0;
    }

    /**
     * Get error rate.
     *
     * @return float
     */
    private function getErrorRate()
    {
        // Implement actual error rate calculation
        return 0.0;
    }

    /**
     * Get uptime percentage.
     *
     * @return float
     */
    private function getUptimePercentage()
    {
        // Implement actual uptime calculation
        return 100.0;
    }

    /**
     * Get active sessions.
     *
     * @return int
     */
    private function getActiveSessions()
    {
        // Implement actual active sessions calculation
        return 0;
    }
} 