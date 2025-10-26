<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessAnalytics;
use App\Models\Order;
use App\Models\Product;
use App\Models\BusinessStaff;
use App\Models\BusinessReview;
use App\Models\BusinessLoyaltyRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use PDF;
use Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class BusinessAnalyticsService extends BaseService
{
    public function __construct()
    {
        // parent::__construct(); // Not needed, as no model is required here
    }

    /**
     * Get business overview analytics
     */
    public function getBusinessOverview(
        Business $business,
        string $startDate,
        string $endDate
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Get total sales
        $totalSales = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->sum('total_amount');

        // Get total orders
        $totalOrders = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->count();

        // Get average order value
        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        // Get total customers
        $totalCustomers = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->distinct('user_id')
            ->count('user_id');

        // Get average rating
        $averageRating = BusinessReview::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->avg('rating');

        // Get top selling products
        $topProducts = Product::where('business_id', $business->id)
            ->withCount(['orderItems' => function ($query) use ($start, $end) {
                $query->whereBetween('created_at', [$start, $end]);
            }])
            ->orderBy('order_items_count', 'desc')
            ->take(5)
            ->get();

        // Get sales by day
        $salesByDay = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->groupBy('date')
            ->get();

        return [
            'total_sales' => $totalSales,
            'total_orders' => $totalOrders,
            'average_order_value' => $averageOrderValue,
            'total_customers' => $totalCustomers,
            'average_rating' => $averageRating,
            'top_products' => $topProducts,
            'sales_by_day' => $salesByDay
        ];
    }

    /**
     * Get sales analytics
     */
    public function getSalesAnalytics(
        Business $business,
        string $startDate,
        string $endDate,
        string $groupBy
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $query = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'completed');

        switch ($groupBy) {
            case 'day':
                $query->select(
                    DB::raw('DATE(created_at) as period'),
                    DB::raw('SUM(total_amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('period');
                break;

            case 'week':
                $query->select(
                    DB::raw('YEARWEEK(created_at) as period'),
                    DB::raw('SUM(total_amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('period');
                break;

            case 'month':
                $query->select(
                    DB::raw('DATE_FORMAT(created_at, "%Y-%m") as period'),
                    DB::raw('SUM(total_amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('period');
                break;

            case 'year':
                $query->select(
                    DB::raw('YEAR(created_at) as period'),
                    DB::raw('SUM(total_amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('period');
                break;
        }

        $sales = $query->get();

        // Get sales by payment method
        $salesByPaymentMethod = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->select('payment_method', DB::raw('SUM(total_amount) as total'))
            ->groupBy('payment_method')
            ->get();

        return [
            'sales_by_period' => $sales,
            'sales_by_payment_method' => $salesByPaymentMethod
        ];
    }

    /**
     * Get customer analytics
     */
    public function getCustomerAnalytics(
        Business $business,
        string $startDate,
        string $endDate
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Get new customers
        $newCustomers = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->select('user_id', DB::raw('MIN(created_at) as first_order'))
            ->groupBy('user_id')
            ->having('first_order', '>=', $start)
            ->count();

        // Get returning customers
        $returningCustomers = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->select('user_id')
            ->groupBy('user_id')
            ->having(DB::raw('COUNT(*)'), '>', 1)
            ->count();

        // Get customer retention rate
        $totalCustomers = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->distinct('user_id')
            ->count('user_id');

        $retentionRate = $totalCustomers > 0 ? ($returningCustomers / $totalCustomers) * 100 : 0;

        // Get top customers
        $topCustomers = Order::where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->select('user_id', DB::raw('SUM(total_amount) as total_spent'))
            ->groupBy('user_id')
            ->orderBy('total_spent', 'desc')
            ->take(10)
            ->with('user')
            ->get();

        return [
            'new_customers' => $newCustomers,
            'returning_customers' => $returningCustomers,
            'retention_rate' => $retentionRate,
            'top_customers' => $topCustomers
        ];
    }

    /**
     * Get product analytics
     */
    public function getProductAnalytics(
        Business $business,
        string $startDate,
        string $endDate,
        ?int $categoryId = null
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $query = Product::where('business_id', $business->id);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // Get top selling products
        $topProducts = $query->withCount(['orderItems' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }])
        ->withSum(['orderItems' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }], 'total_amount')
        ->orderBy('order_items_sum_total_amount', 'desc')
        ->take(10)
        ->get();

        // Get products by category
        $productsByCategory = $query->withCount(['orderItems' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }])
        ->withSum(['orderItems' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }], 'total_amount')
        ->with('category')
        ->get()
        ->groupBy('category.name');

        return [
            'top_products' => $topProducts,
            'products_by_category' => $productsByCategory
        ];
    }

    /**
     * Get staff performance analytics
     */
    public function getStaffPerformanceAnalytics(
        Business $business,
        string $startDate,
        string $endDate,
        ?int $staffId = null
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $query = BusinessStaff::where('business_id', $business->id);

        if ($staffId) {
            $query->where('id', $staffId);
        }

        // Get staff performance
        $staffPerformance = $query->withCount(['orders' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end])
                ->where('status', 'completed');
        }])
        ->withSum(['orders' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end])
                ->where('status', 'completed');
        }], 'total_amount')
        ->with('user')
        ->get();

        // Get staff commissions
        $staffCommissions = $query->withSum(['commissions' => function ($query) use ($start, $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }], 'amount')
        ->with('user')
        ->get();

        return [
            'staff_performance' => $staffPerformance,
            'staff_commissions' => $staffCommissions
        ];
    }

    /**
     * Get loyalty program analytics
     */
    public function getLoyaltyProgramAnalytics(
        Business $business,
        string $startDate,
        string $endDate
    ): array {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Get total points earned
        $totalPointsEarned = DB::table('loyalty_points')
            ->where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('type', 'earn')
            ->sum('points');

        // Get total points redeemed
        $totalPointsRedeemed = DB::table('loyalty_points')
            ->where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('type', 'redeem')
            ->sum('points');

        // Get active loyalty members
        $activeMembers = DB::table('loyalty_points')
            ->where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->distinct('user_id')
            ->count('user_id');

        // Get top loyalty members
        $topMembers = DB::table('loyalty_points')
            ->where('business_id', $business->id)
            ->whereBetween('created_at', [$start, $end])
            ->select('user_id', DB::raw('SUM(CASE WHEN type = "earn" THEN points ELSE -points END) as total_points'))
            ->groupBy('user_id')
            ->orderBy('total_points', 'desc')
            ->take(10)
            ->get();

        return [
            'total_points_earned' => $totalPointsEarned,
            'total_points_redeemed' => $totalPointsRedeemed,
            'active_members' => $activeMembers,
            'top_members' => $topMembers
        ];
    }

    /**
     * Export analytics report
     */
    public function exportAnalyticsReport(
        Business $business,
        string $startDate,
        string $endDate,
        string $type,
        string $format
    ): string {
        $data = match ($type) {
            'overview' => $this->getBusinessOverview($business, $startDate, $endDate),
            'sales' => $this->getSalesAnalytics($business, $startDate, $endDate, 'month'),
            'customers' => $this->getCustomerAnalytics($business, $startDate, $endDate),
            'products' => $this->getProductAnalytics($business, $startDate, $endDate),
            'staff' => $this->getStaffPerformanceAnalytics($business, $startDate, $endDate),
            'loyalty' => $this->getLoyaltyProgramAnalytics($business, $startDate, $endDate),
            default => throw new \InvalidArgumentException('Invalid report type')
        };

        $filename = "business_{$business->id}_{$type}_report_{$startDate}_to_{$endDate}";

        switch ($format) {
            case 'pdf':
                $pdf = PDF::loadView('reports.analytics.' . $type, [
                    'business' => $business,
                    'data' => $data,
                    'startDate' => $startDate,
                    'endDate' => $endDate
                ]);
                $path = "reports/{$filename}.pdf";
                Storage::put($path, $pdf->output());
                break;

            case 'excel':
                $path = "reports/{$filename}.xlsx";
                Excel::store(
                    new AnalyticsExport($data, $type),
                    $path
                );
                break;

            case 'csv':
                $path = "reports/{$filename}.csv";
                Excel::store(
                    new AnalyticsExport($data, $type),
                    $path
                );
                break;

            default:
                throw new \InvalidArgumentException('Invalid export format');
        }

        return Storage::url($path);
    }

    public function generateAnalytics(Business $business, string $periodType, Carbon $date)
    {
        try {
            DB::beginTransaction();

            $analytics = BusinessAnalytics::updateOrCreate(
                [
                    'business_id' => $business->id,
                    'date' => $date,
                    'period_type' => $periodType
                ],
                []
            );

            // Calculate all metrics
            $analytics->calculateSalesMetrics();
            $analytics->calculateOrderMetrics();
            $analytics->calculateCustomerMetrics();
            $analytics->calculateProductMetrics();
            $analytics->calculateStaffMetrics();
            $analytics->calculateReviewMetrics();
            $analytics->calculateLoyaltyMetrics();
            $analytics->calculateFinancialMetrics();
            $analytics->calculateOperationalMetrics();
            $analytics->calculateMarketingMetrics();

            DB::commit();
            return $analytics;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating business analytics: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getAnalytics(Business $business, array $filters = [])
    {
        try {
            $query = BusinessAnalytics::where('business_id', $business->id);

            if (isset($filters['start_date'])) {
                $query->where('date', '>=', $filters['start_date']);
            }

            if (isset($filters['end_date'])) {
                $query->where('date', '<=', $filters['end_date']);
            }

            if (isset($filters['period_type'])) {
                $query->where('period_type', $filters['period_type']);
            }

            return $query->orderBy('date', 'desc')->get();
        } catch (\Exception $e) {
            Log::error('Error retrieving business analytics: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getAnalyticsSummary(Business $business, string $periodType, Carbon $date)
    {
        try {
            $analytics = BusinessAnalytics::where('business_id', $business->id)
                ->where('period_type', $periodType)
                ->where('date', $date)
                ->first();

            if (!$analytics) {
                $analytics = $this->generateAnalytics($business, $periodType, $date);
            }

            return [
                'sales_summary' => $this->getSalesSummary($analytics),
                'order_summary' => $this->getOrderSummary($analytics),
                'customer_summary' => $this->getCustomerSummary($analytics),
                'product_summary' => $this->getProductSummary($analytics),
                'staff_summary' => $this->getStaffSummary($analytics),
                'review_summary' => $this->getReviewSummary($analytics),
                'loyalty_summary' => $this->getLoyaltySummary($analytics),
                'financial_summary' => $this->getFinancialSummary($analytics),
                'operational_summary' => $this->getOperationalSummary($analytics),
                'marketing_summary' => $this->getMarketingSummary($analytics)
            ];
        } catch (\Exception $e) {
            Log::error('Error retrieving analytics summary: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getTrends(Business $business, string $metric, string $periodType, int $periods = 12)
    {
        try {
            $endDate = Carbon::now();
            $startDate = $this->getStartDate($periodType, $periods);

            $analytics = BusinessAnalytics::where('business_id', $business->id)
                ->where('period_type', $periodType)
                ->whereBetween('date', [$startDate, $endDate])
                ->orderBy('date')
                ->get();

            return $this->calculateTrends($analytics, $metric);
        } catch (\Exception $e) {
            Log::error('Error calculating trends: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getComparisons(Business $business, string $periodType, Carbon $date)
    {
        try {
            $currentAnalytics = $this->getAnalyticsSummary($business, $periodType, $date);
            $previousAnalytics = $this->getAnalyticsSummary(
                $business,
                $periodType,
                $this->getPreviousDate($periodType, $date)
            );

            return [
                'sales_comparison' => $this->compareMetrics(
                    $currentAnalytics['sales_summary'],
                    $previousAnalytics['sales_summary']
                ),
                'order_comparison' => $this->compareMetrics(
                    $currentAnalytics['order_summary'],
                    $previousAnalytics['order_summary']
                ),
                'customer_comparison' => $this->compareMetrics(
                    $currentAnalytics['customer_summary'],
                    $previousAnalytics['customer_summary']
                ),
                'product_comparison' => $this->compareMetrics(
                    $currentAnalytics['product_summary'],
                    $previousAnalytics['product_summary']
                ),
                'staff_comparison' => $this->compareMetrics(
                    $currentAnalytics['staff_summary'],
                    $previousAnalytics['staff_summary']
                ),
                'review_comparison' => $this->compareMetrics(
                    $currentAnalytics['review_summary'],
                    $previousAnalytics['review_summary']
                ),
                'loyalty_comparison' => $this->compareMetrics(
                    $currentAnalytics['loyalty_summary'],
                    $previousAnalytics['loyalty_summary']
                ),
                'financial_comparison' => $this->compareMetrics(
                    $currentAnalytics['financial_summary'],
                    $previousAnalytics['financial_summary']
                ),
                'operational_comparison' => $this->compareMetrics(
                    $currentAnalytics['operational_summary'],
                    $previousAnalytics['operational_summary']
                ),
                'marketing_comparison' => $this->compareMetrics(
                    $currentAnalytics['marketing_summary'],
                    $previousAnalytics['marketing_summary']
                )
            ];
        } catch (\Exception $e) {
            Log::error('Error calculating comparisons: ' . $e->getMessage());
            throw $e;
        }
    }

    // Helper Methods
    protected function getSalesSummary($analytics)
    {
        return [
            'total_sales' => $analytics->sales_metrics['total_sales'] ?? 0,
            'average_order_value' => $analytics->sales_metrics['average_order_value'] ?? 0,
            'total_orders' => $analytics->sales_metrics['total_orders'] ?? 0,
            'growth_rate' => $analytics->sales_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getOrderSummary($analytics)
    {
        return [
            'total_orders' => $analytics->order_metrics['total_orders'] ?? 0,
            'completed_orders' => $analytics->order_metrics['completed_orders'] ?? 0,
            'cancelled_orders' => $analytics->order_metrics['cancelled_orders'] ?? 0,
            'growth_rate' => $analytics->order_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getCustomerSummary($analytics)
    {
        return [
            'new_customers' => $analytics->customer_metrics['new_customers'] ?? 0,
            'returning_customers' => $analytics->customer_metrics['returning_customers'] ?? 0,
            'retention_rate' => $analytics->customer_metrics['customer_retention_rate'] ?? 0,
            'growth_rate' => $analytics->customer_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getProductSummary($analytics)
    {
        return [
            'total_products' => $analytics->product_metrics['total_products'] ?? 0,
            'active_products' => $analytics->product_metrics['active_products'] ?? 0,
            'inventory_turnover' => $analytics->product_metrics['inventory_turnover_rate'] ?? 0,
            'growth_rate' => $analytics->product_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getStaffSummary($analytics)
    {
        return [
            'total_staff' => $analytics->staff_metrics['total_staff'] ?? 0,
            'active_staff' => $analytics->staff_metrics['active_staff'] ?? 0,
            'average_performance' => $analytics->staff_metrics['staff_performance']['average'] ?? 0,
            'growth_rate' => $analytics->staff_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getReviewSummary($analytics)
    {
        return [
            'total_reviews' => $analytics->review_metrics['total_reviews'] ?? 0,
            'average_rating' => $analytics->review_metrics['average_rating'] ?? 0,
            'response_rate' => $analytics->review_metrics['response_rate'] ?? 0,
            'growth_rate' => $analytics->review_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getLoyaltySummary($analytics)
    {
        return [
            'total_members' => $analytics->loyalty_metrics['total_members'] ?? 0,
            'active_members' => $analytics->loyalty_metrics['active_members'] ?? 0,
            'redemption_rate' => $analytics->loyalty_metrics['redemption_rate'] ?? 0,
            'growth_rate' => $analytics->loyalty_metrics['growth_rate'] ?? 0
        ];
    }

    protected function getFinancialSummary($analytics)
    {
        return [
            'revenue' => $analytics->financial_metrics['revenue'] ?? 0,
            'expenses' => $analytics->financial_metrics['expenses'] ?? 0,
            'profit' => $analytics->financial_metrics['profit'] ?? 0,
            'profit_margin' => $analytics->financial_metrics['profit_margin'] ?? 0
        ];
    }

    protected function getOperationalSummary($analytics)
    {
        return [
            'operating_hours' => $analytics->operational_metrics['operating_hours'] ?? 0,
            'resource_utilization' => $analytics->operational_metrics['resource_utilization'] ?? 0,
            'cost_per_order' => $analytics->operational_metrics['cost_per_order'] ?? 0,
            'efficiency_score' => $analytics->operational_metrics['efficiency_metrics']['score'] ?? 0
        ];
    }

    protected function getMarketingSummary($analytics)
    {
        return [
            'campaign_performance' => $analytics->marketing_metrics['campaign_performance'] ?? 0,
            'acquisition_cost' => $analytics->marketing_metrics['customer_acquisition_cost'] ?? 0,
            'lifetime_value' => $analytics->marketing_metrics['customer_lifetime_value'] ?? 0,
            'marketing_roi' => $analytics->marketing_metrics['marketing_roi'] ?? 0
        ];
    }

    protected function getStartDate(string $periodType, int $periods)
    {
        return match($periodType) {
            'daily' => Carbon::now()->subDays($periods),
            'weekly' => Carbon::now()->subWeeks($periods),
            'monthly' => Carbon::now()->subMonths($periods),
            'yearly' => Carbon::now()->subYears($periods),
            default => Carbon::now()->subMonths($periods)
        };
    }

    protected function getPreviousDate(string $periodType, Carbon $date)
    {
        return match($periodType) {
            'daily' => $date->copy()->subDay(),
            'weekly' => $date->copy()->subWeek(),
            'monthly' => $date->copy()->subMonth(),
            'yearly' => $date->copy()->subYear(),
            default => $date->copy()->subMonth()
        };
    }

    protected function calculateTrends($analytics, string $metric)
    {
        $values = $analytics->pluck($metric)->toArray();
        $dates = $analytics->pluck('date')->toArray();

        return [
            'values' => $values,
            'dates' => $dates,
            'trend' => $this->calculateTrendLine($values),
            'growth_rate' => $this->calculateGrowthRate($values)
        ];
    }

    protected function calculateTrendLine($values)
    {
        $n = count($values);
        if ($n < 2) {
            return 0;
        }

        $sumX = 0;
        $sumY = 0;
        $sumXY = 0;
        $sumX2 = 0;

        for ($i = 0; $i < $n; $i++) {
            $sumX += $i;
            $sumY += $values[$i];
            $sumXY += $i * $values[$i];
            $sumX2 += $i * $i;
        }

        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        return $slope;
    }

    protected function calculateGrowthRate($values)
    {
        $n = count($values);
        if ($n < 2) {
            return 0;
        }

        $firstValue = $values[0];
        $lastValue = $values[$n - 1];

        if ($firstValue === 0) {
            return 0;
        }

        return (($lastValue - $firstValue) / $firstValue) * 100;
    }

    protected function compareMetrics($current, $previous)
    {
        $comparison = [];
        foreach ($current as $key => $value) {
            $previousValue = $previous[$key] ?? 0;
            $comparison[$key] = [
                'current' => $value,
                'previous' => $previousValue,
                'change' => $previousValue !== 0 ? (($value - $previousValue) / $previousValue) * 100 : 0
            ];
        }
        return $comparison;
    }

    public function getAnalyticsByPeriod(Business $business, string $periodType, string $startDate, string $endDate): Collection
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $analytics = collect();

        switch ($periodType) {
            case 'daily':
                $periods = $this->getDailyPeriods($start, $end);
                break;
            case 'weekly':
                $periods = $this->getWeeklyPeriods($start, $end);
                break;
            case 'monthly':
                $periods = $this->getMonthlyPeriods($start, $end);
                break;
            case 'yearly':
                $periods = $this->getYearlyPeriods($start, $end);
                break;
            default:
                throw new \InvalidArgumentException('Invalid period type');
        }

        foreach ($periods as $period) {
            $analytic = $this->calculateAnalytics($business, $period['start'], $period['end']);
            $analytics->push($analytic);
        }

        return $analytics;
    }

    protected function getDailyPeriods(Carbon $start, Carbon $end): array
    {
        $periods = [];
        $current = $start->copy();

        while ($current->lte($end)) {
            $periods[] = [
                'start' => $current->copy()->startOfDay(),
                'end' => $current->copy()->endOfDay()
            ];
            $current->addDay();
        }

        return $periods;
    }

    protected function getWeeklyPeriods(Carbon $start, Carbon $end): array
    {
        $periods = [];
        $current = $start->copy()->startOfWeek();

        while ($current->lte($end)) {
            $periods[] = [
                'start' => $current->copy(),
                'end' => $current->copy()->endOfWeek()
            ];
            $current->addWeek();
        }

        return $periods;
    }

    protected function getMonthlyPeriods(Carbon $start, Carbon $end): array
    {
        $periods = [];
        $current = $start->copy()->startOfMonth();

        while ($current->lte($end)) {
            $periods[] = [
                'start' => $current->copy(),
                'end' => $current->copy()->endOfMonth()
            ];
            $current->addMonth();
        }

        return $periods;
    }

    protected function getYearlyPeriods(Carbon $start, Carbon $end): array
    {
        $periods = [];
        $current = $start->copy()->startOfYear();

        while ($current->lte($end)) {
            $periods[] = [
                'start' => $current->copy(),
                'end' => $current->copy()->endOfYear()
            ];
            $current->addYear();
        }

        return $periods;
    }

    protected function calculateAnalytics(Business $business, Carbon $start, Carbon $end): BusinessAnalytics
    {
        $analytics = new BusinessAnalytics([
            'business_id' => $business->id,
            'date' => $start,
            'period_type' => $this->getPeriodType($start, $end),
            'metrics' => [
                'sales' => $this->calculateSalesMetrics($business, $start, $end),
                'orders' => $this->calculateOrderMetrics($business, $start, $end),
                'customers' => $this->calculateCustomerMetrics($business, $start, $end),
                'products' => $this->calculateProductMetrics($business, $start, $end),
                'staff' => $this->calculateStaffMetrics($business, $start, $end),
                'reviews' => $this->calculateReviewMetrics($business, $start, $end),
                'loyalty' => $this->calculateLoyaltyMetrics($business, $start, $end),
                'financial' => $this->calculateFinancialMetrics($business, $start, $end),
                'operational' => $this->calculateOperationalMetrics($business, $start, $end),
                'marketing' => $this->calculateMarketingMetrics($business, $start, $end)
            ]
        ]);

        $analytics->save();
        return $analytics;
    }

    protected function getPeriodType(Carbon $start, Carbon $end): string
    {
        $diff = $start->diffInDays($end);
        
        if ($diff <= 1) {
            return 'daily';
        } elseif ($diff <= 7) {
            return 'weekly';
        } elseif ($diff <= 31) {
            return 'monthly';
        } else {
            return 'yearly';
        }
    }

    protected function calculateSalesMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $orders = $business->orders()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $totalRevenue = $orders->sum('total_amount');
        $totalOrders = $orders->count();
        $totalItemsSold = $orders->sum('total_items');
        $refunds = $orders->where('status', 'refunded')->count();

        return [
            'total_revenue' => $totalRevenue,
            'average_order_value' => $totalOrders > 0 ? $totalRevenue / $totalOrders : 0,
            'total_orders' => $totalOrders,
            'total_items_sold' => $totalItemsSold,
            'refund_rate' => $totalOrders > 0 ? ($refunds / $totalOrders) * 100 : 0,
            'sales_by_category' => $this->calculateSalesByCategory($business, $start, $end),
            'sales_by_product' => $this->calculateSalesByProduct($business, $start, $end),
            'sales_by_payment_method' => $this->calculateSalesByPaymentMethod($business, $start, $end)
        ];
    }

    protected function calculateOrderMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $orders = $business->orders()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'total_orders' => $orders->count(),
            'average_order_value' => $orders->avg('total_amount'),
            'orders_by_status' => $this->calculateOrdersByStatus($orders),
            'orders_by_channel' => $this->calculateOrdersByChannel($orders),
            'orders_by_payment_method' => $this->calculateOrdersByPaymentMethod($orders),
            'orders_by_shipping_method' => $this->calculateOrdersByShippingMethod($orders),
            'average_items_per_order' => $orders->avg('total_items'),
            'order_completion_rate' => $this->calculateOrderCompletionRate($orders)
        ];
    }

    protected function calculateCustomerMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $customers = $business->customers()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $newCustomers = $customers->where('created_at', '>=', $start)->count();
        $returningCustomers = $customers->where('created_at', '<', $start)->count();
        $totalCustomers = $customers->count();

        return [
            'new_customers' => $newCustomers,
            'returning_customers' => $returningCustomers,
            'total_customers' => $totalCustomers,
            'customer_retention_rate' => $this->calculateCustomerRetentionRate($business, $start, $end),
            'average_customer_value' => $this->calculateAverageCustomerValue($business, $start, $end),
            'customer_lifetime_value' => $this->calculateCustomerLifetimeValue($business, $start, $end),
            'customer_acquisition_cost' => $this->calculateCustomerAcquisitionCost($business, $start, $end),
            'customer_churn_rate' => $this->calculateCustomerChurnRate($business, $start, $end)
        ];
    }

    protected function calculateProductMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $products = $business->products()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'total_products' => $products->count(),
            'total_items_sold' => $this->calculateTotalItemsSold($business, $start, $end),
            'average_product_price' => $products->avg('price'),
            'top_products' => $this->calculateTopProducts($business, $start, $end),
            'top_categories' => $this->calculateTopCategories($business, $start, $end),
            'product_views' => $this->calculateProductViews($business, $start, $end),
            'conversion_rate' => $this->calculateProductConversionRate($business, $start, $end),
            'inventory_turnover' => $this->calculateInventoryTurnover($business, $start, $end)
        ];
    }

    protected function calculateStaffMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $staff = $business->staff()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'total_staff' => $staff->count(),
            'active_staff' => $staff->where('status', 'active')->count(),
            'staff_performance' => $this->calculateStaffPerformance($business, $start, $end),
            'average_order_handling_time' => $this->calculateAverageOrderHandlingTime($business, $start, $end),
            'customer_satisfaction_score' => $this->calculateCustomerSatisfactionScore($business, $start, $end),
            'staff_attendance_rate' => $this->calculateStaffAttendanceRate($business, $start, $end),
            'staff_commission' => $this->calculateStaffCommission($business, $start, $end)
        ];
    }

    protected function calculateReviewMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $reviews = $business->reviews()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        return [
            'total_reviews' => $reviews->count(),
            'average_rating' => $reviews->avg('rating'),
            'rating_distribution' => $this->calculateRatingDistribution($reviews),
            'review_sentiment' => $this->calculateReviewSentiment($reviews),
            'response_rate' => $this->calculateReviewResponseRate($reviews),
            'average_response_time' => $this->calculateAverageResponseTime($reviews),
            'review_sources' => $this->calculateReviewSources($reviews)
        ];
    }

    protected function calculateLoyaltyMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $loyaltyProgram = $business->loyaltyProgram;
        
        return [
            'points_issued' => $this->calculatePointsIssued($business, $start, $end),
            'points_redeemed' => $this->calculatePointsRedeemed($business, $start, $end),
            'active_members' => $this->calculateActiveMembers($business, $start, $end),
            'member_retention_rate' => $this->calculateMemberRetentionRate($business, $start, $end),
            'average_points_per_member' => $this->calculateAveragePointsPerMember($business, $start, $end),
            'redemption_rate' => $this->calculateRedemptionRate($business, $start, $end),
            'loyalty_program_cost' => $this->calculateLoyaltyProgramCost($business, $start, $end)
        ];
    }

    protected function calculateFinancialMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        $orders = $business->orders()
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $totalRevenue = $orders->sum('total_amount');
        $totalCost = $orders->sum('total_cost');
        $totalProfit = $totalRevenue - $totalCost;

        return [
            'total_revenue' => $totalRevenue,
            'total_orders' => $orders->count(),
            'average_order_value' => $orders->avg('total_amount'),
            'financial_summary' => [
                'revenue' => $totalRevenue,
                'cost' => $totalCost,
                'profit' => $totalProfit
            ],
            'profit_margin' => $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0,
            'operating_costs' => $this->calculateOperatingCosts($business, $start, $end),
            'tax_liability' => $this->calculateTaxLiability($business, $start, $end),
            'cash_flow' => $this->calculateCashFlow($business, $start, $end)
        ];
    }

    protected function calculateOperationalMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        return [
            'operational_efficiency' => $this->calculateOperationalEfficiency($business, $start, $end),
            'inventory_levels' => $this->calculateInventoryLevels($business, $start, $end),
            'order_fulfillment_time' => $this->calculateOrderFulfillmentTime($business, $start, $end),
            'resource_utilization' => $this->calculateResourceUtilization($business, $start, $end),
            'quality_metrics' => $this->calculateQualityMetrics($business, $start, $end),
            'waste_reduction' => $this->calculateWasteReduction($business, $start, $end),
            'energy_consumption' => $this->calculateEnergyConsumption($business, $start, $end)
        ];
    }

    protected function calculateMarketingMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        return [
            'conversion_rate' => $this->calculateConversionRate($business, $start, $end),
            'bounce_rate' => $this->calculateBounceRate($business, $start, $end),
            'average_session_duration' => $this->calculateAverageSessionDuration($business, $start, $end),
            'total_page_views' => $this->calculateTotalPageViews($business, $start, $end),
            'unique_visitors' => $this->calculateUniqueVisitors($business, $start, $end),
            'campaign_performance' => $this->calculateCampaignPerformance($business, $start, $end),
            'social_media_engagement' => $this->calculateSocialMediaEngagement($business, $start, $end),
            'email_marketing_metrics' => $this->calculateEmailMarketingMetrics($business, $start, $end),
            'advertising_roi' => $this->calculateAdvertisingROI($business, $start, $end)
        ];
    }

    // Helper methods for calculating specific metrics
    protected function calculateSalesByCategory(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating sales by category
        return [];
    }

    protected function calculateSalesByProduct(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating sales by product
        return [];
    }

    protected function calculateSalesByPaymentMethod(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating sales by payment method
        return [];
    }

    protected function calculateOrdersByStatus($orders): array
    {
        // Implementation for calculating orders by status
        return [];
    }

    protected function calculateOrdersByChannel($orders): array
    {
        // Implementation for calculating orders by channel
        return [];
    }

    protected function calculateOrdersByPaymentMethod($orders): array
    {
        // Implementation for calculating orders by payment method
        return [];
    }

    protected function calculateOrdersByShippingMethod($orders): array
    {
        // Implementation for calculating orders by shipping method
        return [];
    }

    protected function calculateOrderCompletionRate($orders): float
    {
        // Implementation for calculating order completion rate
        return 0.0;
    }

    protected function calculateCustomerRetentionRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating customer retention rate
        return 0.0;
    }

    protected function calculateAverageCustomerValue(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating average customer value
        return 0.0;
    }

    protected function calculateCustomerLifetimeValue(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating customer lifetime value
        return 0.0;
    }

    protected function calculateCustomerAcquisitionCost(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating customer acquisition cost
        return 0.0;
    }

    protected function calculateCustomerChurnRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating customer churn rate
        return 0.0;
    }

    protected function calculateTotalItemsSold(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating total items sold
        return 0;
    }

    protected function calculateTopProducts(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating top products
        return [];
    }

    protected function calculateTopCategories(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating top categories
        return [];
    }

    protected function calculateProductViews(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating product views
        return 0;
    }

    protected function calculateProductConversionRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating product conversion rate
        return 0.0;
    }

    protected function calculateInventoryTurnover(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating inventory turnover
        return 0.0;
    }

    protected function calculateStaffPerformance(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating staff performance
        return [];
    }

    protected function calculateAverageOrderHandlingTime(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating average order handling time
        return 0.0;
    }

    protected function calculateCustomerSatisfactionScore(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating customer satisfaction score
        return 0.0;
    }

    protected function calculateStaffAttendanceRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating staff attendance rate
        return 0.0;
    }

    protected function calculateStaffCommission(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating staff commission
        return 0.0;
    }

    protected function calculateRatingDistribution($reviews): array
    {
        // Implementation for calculating rating distribution
        return [];
    }

    protected function calculateReviewSentiment($reviews): array
    {
        // Implementation for calculating review sentiment
        return [];
    }

    protected function calculateReviewResponseRate($reviews): float
    {
        // Implementation for calculating review response rate
        return 0.0;
    }

    protected function calculateAverageResponseTime($reviews): float
    {
        // Implementation for calculating average response time
        return 0.0;
    }

    protected function calculateReviewSources($reviews): array
    {
        // Implementation for calculating review sources
        return [];
    }

    protected function calculatePointsIssued(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating points issued
        return 0;
    }

    protected function calculatePointsRedeemed(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating points redeemed
        return 0;
    }

    protected function calculateActiveMembers(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating active members
        return 0;
    }

    protected function calculateMemberRetentionRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating member retention rate
        return 0.0;
    }

    protected function calculateAveragePointsPerMember(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating average points per member
        return 0.0;
    }

    protected function calculateRedemptionRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating redemption rate
        return 0.0;
    }

    protected function calculateLoyaltyProgramCost(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating loyalty program cost
        return 0.0;
    }

    protected function calculateOperatingCosts(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating operating costs
        return 0.0;
    }

    protected function calculateTaxLiability(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating tax liability
        return 0.0;
    }

    protected function calculateCashFlow(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating cash flow
        return 0.0;
    }

    protected function calculateOperationalEfficiency(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating operational efficiency
        return 0.0;
    }

    protected function calculateInventoryLevels(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating inventory levels
        return [];
    }

    protected function calculateOrderFulfillmentTime(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating order fulfillment time
        return 0.0;
    }

    protected function calculateResourceUtilization(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating resource utilization
        return 0.0;
    }

    protected function calculateQualityMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating quality metrics
        return [];
    }

    protected function calculateWasteReduction(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating waste reduction
        return 0.0;
    }

    protected function calculateEnergyConsumption(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating energy consumption
        return 0.0;
    }

    protected function calculateConversionRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating conversion rate
        return 0.0;
    }

    protected function calculateBounceRate(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating bounce rate
        return 0.0;
    }

    protected function calculateAverageSessionDuration(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating average session duration
        return 0.0;
    }

    protected function calculateTotalPageViews(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating total page views
        return 0;
    }

    protected function calculateUniqueVisitors(Business $business, Carbon $start, Carbon $end): int
    {
        // Implementation for calculating unique visitors
        return 0;
    }

    protected function calculateCampaignPerformance(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating campaign performance
        return [];
    }

    protected function calculateSocialMediaEngagement(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating social media engagement
        return [];
    }

    protected function calculateEmailMarketingMetrics(Business $business, Carbon $start, Carbon $end): array
    {
        // Implementation for calculating email marketing metrics
        return [];
    }

    protected function calculateAdvertisingROI(Business $business, Carbon $start, Carbon $end): float
    {
        // Implementation for calculating advertising ROI
        return 0.0;
    }
} 