<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessAnalytics extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'date',
        'period_type',
        'sales_metrics',
        'order_metrics',
        'customer_metrics',
        'product_metrics',
        'staff_metrics',
        'review_metrics',
        'loyalty_metrics',
        'financial_metrics',
        'operational_metrics',
        'marketing_metrics'
    ];

    protected $casts = [
        'date' => 'date',
        'sales_metrics' => 'array',
        'order_metrics' => 'array',
        'customer_metrics' => 'array',
        'product_metrics' => 'array',
        'staff_metrics' => 'array',
        'review_metrics' => 'array',
        'loyalty_metrics' => 'array',
        'financial_metrics' => 'array',
        'operational_metrics' => 'array',
        'marketing_metrics' => 'array'
    ];

    const PERIOD_TYPES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly'
    ];

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // Scopes
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeByPeriodType($query, $periodType)
    {
        return $query->where('period_type', $periodType);
    }

    public function scopeDaily($query)
    {
        return $query->where('period_type', 'daily');
    }

    public function scopeWeekly($query)
    {
        return $query->where('period_type', 'weekly');
    }

    public function scopeMonthly($query)
    {
        return $query->where('period_type', 'monthly');
    }

    public function scopeYearly($query)
    {
        return $query->where('period_type', 'yearly');
    }

    // Methods
    public function calculateSalesMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $orders = $this->business->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->get();

        $this->sales_metrics = [
            'total_sales' => $orders->sum('total_amount'),
            'average_order_value' => $orders->avg('total_amount'),
            'total_orders' => $orders->count(),
            'sales_by_category' => $this->calculateSalesByCategory($orders),
            'sales_by_hour' => $this->calculateSalesByHour($orders),
            'sales_by_day' => $this->calculateSalesByDay($orders),
            'growth_rate' => $this->calculateGrowthRate('sales_metrics.total_sales')
        ];

        $this->save();
    }

    public function calculateOrderMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $orders = $this->business->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $this->order_metrics = [
            'total_orders' => $orders->count(),
            'completed_orders' => $orders->where('status', 'completed')->count(),
            'cancelled_orders' => $orders->where('status', 'cancelled')->count(),
            'average_order_time' => $this->calculateAverageOrderTime($orders),
            'order_status_distribution' => $this->calculateOrderStatusDistribution($orders),
            'order_source_distribution' => $this->calculateOrderSourceDistribution($orders),
            'growth_rate' => $this->calculateGrowthRate('order_metrics.total_orders')
        ];

        $this->save();
    }

    public function calculateCustomerMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $customers = $this->business->customers()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $this->customer_metrics = [
            'new_customers' => $customers->count(),
            'returning_customers' => $this->calculateReturningCustomers($startDate, $endDate),
            'customer_retention_rate' => $this->calculateCustomerRetentionRate(),
            'average_customer_value' => $this->calculateAverageCustomerValue(),
            'customer_satisfaction_score' => $this->calculateCustomerSatisfactionScore(),
            'growth_rate' => $this->calculateGrowthRate('customer_metrics.new_customers')
        ];

        $this->save();
    }

    public function calculateProductMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $products = $this->business->products()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $this->product_metrics = [
            'total_products' => $products->count(),
            'active_products' => $products->where('is_active', true)->count(),
            'top_selling_products' => $this->calculateTopSellingProducts($startDate, $endDate),
            'product_categories_distribution' => $this->calculateProductCategoriesDistribution(),
            'inventory_turnover_rate' => $this->calculateInventoryTurnoverRate(),
            'growth_rate' => $this->calculateGrowthRate('product_metrics.total_products')
        ];

        $this->save();
    }

    public function calculateStaffMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $staff = $this->business->staff()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $this->staff_metrics = [
            'total_staff' => $staff->count(),
            'active_staff' => $staff->where('is_active', true)->count(),
            'staff_performance' => $this->calculateStaffPerformance($startDate, $endDate),
            'staff_attendance' => $this->calculateStaffAttendance($startDate, $endDate),
            'staff_commission' => $this->calculateStaffCommission($startDate, $endDate),
            'growth_rate' => $this->calculateGrowthRate('staff_metrics.total_staff')
        ];

        $this->save();
    }

    public function calculateReviewMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $reviews = $this->business->reviews()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $this->review_metrics = [
            'total_reviews' => $reviews->count(),
            'average_rating' => $reviews->avg('rating'),
            'rating_distribution' => $this->calculateRatingDistribution($reviews),
            'review_categories' => $this->calculateReviewCategories($reviews),
            'response_rate' => $this->calculateReviewResponseRate($reviews),
            'growth_rate' => $this->calculateGrowthRate('review_metrics.total_reviews')
        ];

        $this->save();
    }

    public function calculateLoyaltyMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $this->loyalty_metrics = [
            'total_members' => $this->calculateTotalLoyaltyMembers(),
            'active_members' => $this->calculateActiveLoyaltyMembers($startDate, $endDate),
            'points_issued' => $this->calculatePointsIssued($startDate, $endDate),
            'points_redeemed' => $this->calculatePointsRedeemed($startDate, $endDate),
            'redemption_rate' => $this->calculateRedemptionRate(),
            'growth_rate' => $this->calculateGrowthRate('loyalty_metrics.total_members')
        ];

        $this->save();
    }

    public function calculateFinancialMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $this->financial_metrics = [
            'revenue' => $this->calculateRevenue($startDate, $endDate),
            'expenses' => $this->calculateExpenses($startDate, $endDate),
            'profit' => $this->calculateProfit($startDate, $endDate),
            'profit_margin' => $this->calculateProfitMargin(),
            'cash_flow' => $this->calculateCashFlow($startDate, $endDate),
            'growth_rate' => $this->calculateGrowthRate('financial_metrics.revenue')
        ];

        $this->save();
    }

    public function calculateOperationalMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $this->operational_metrics = [
            'operating_hours' => $this->calculateOperatingHours(),
            'peak_hours' => $this->calculatePeakHours($startDate, $endDate),
            'resource_utilization' => $this->calculateResourceUtilization(),
            'efficiency_metrics' => $this->calculateEfficiencyMetrics(),
            'cost_per_order' => $this->calculateCostPerOrder(),
            'growth_rate' => $this->calculateGrowthRate('operational_metrics.operating_hours')
        ];

        $this->save();
    }

    public function calculateMarketingMetrics()
    {
        $startDate = $this->getPeriodStartDate();
        $endDate = $this->getPeriodEndDate();

        $this->marketing_metrics = [
            'campaign_performance' => $this->calculateCampaignPerformance($startDate, $endDate),
            'customer_acquisition_cost' => $this->calculateCustomerAcquisitionCost(),
            'customer_lifetime_value' => $this->calculateCustomerLifetimeValue(),
            'marketing_roi' => $this->calculateMarketingROI(),
            'channel_performance' => $this->calculateChannelPerformance(),
            'growth_rate' => $this->calculateGrowthRate('marketing_metrics.campaign_performance')
        ];

        $this->save();
    }

    // Helper Methods
    protected function getPeriodStartDate()
    {
        return match($this->period_type) {
            'daily' => $this->date->startOfDay(),
            'weekly' => $this->date->startOfWeek(),
            'monthly' => $this->date->startOfMonth(),
            'yearly' => $this->date->startOfYear(),
            default => $this->date
        };
    }

    protected function getPeriodEndDate()
    {
        return match($this->period_type) {
            'daily' => $this->date->endOfDay(),
            'weekly' => $this->date->endOfWeek(),
            'monthly' => $this->date->endOfMonth(),
            'yearly' => $this->date->endOfYear(),
            default => $this->date
        };
    }

    protected function calculateGrowthRate($metricPath)
    {
        $previousPeriod = $this->getPreviousPeriod();
        if (!$previousPeriod) {
            return 0;
        }

        $currentValue = data_get($this->toArray(), $metricPath, 0);
        $previousValue = data_get($previousPeriod->toArray(), $metricPath, 0);

        if ($previousValue === 0) {
            return 0;
        }

        return (($currentValue - $previousValue) / $previousValue) * 100;
    }

    protected function getPreviousPeriod()
    {
        return self::where('business_id', $this->business_id)
            ->where('period_type', $this->period_type)
            ->where('date', '<', $this->date)
            ->latest('date')
            ->first();
    }

    // Static Methods
    public static function getPeriodTypes()
    {
        return self::PERIOD_TYPES;
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::created(function ($analytics) {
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
        });
    }

    public function getSalesMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->sales_metrics;
        }

        return $this->sales_metrics[$key] ?? $default;
    }

    public function getOrderMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->order_metrics;
        }

        return $this->order_metrics[$key] ?? $default;
    }

    public function getCustomerMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->customer_metrics;
        }

        return $this->customer_metrics[$key] ?? $default;
    }

    public function getProductMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->product_metrics;
        }

        return $this->product_metrics[$key] ?? $default;
    }

    public function getStaffMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->staff_metrics;
        }

        return $this->staff_metrics[$key] ?? $default;
    }

    public function getReviewMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->review_metrics;
        }

        return $this->review_metrics[$key] ?? $default;
    }

    public function getLoyaltyMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->loyalty_metrics;
        }

        return $this->loyalty_metrics[$key] ?? $default;
    }

    public function getFinancialMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->financial_metrics;
        }

        return $this->financial_metrics[$key] ?? $default;
    }

    public function getOperationalMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->operational_metrics;
        }

        return $this->operational_metrics[$key] ?? $default;
    }

    public function getMarketingMetric($key = null, $default = null)
    {
        if ($key === null) {
            return $this->marketing_metrics;
        }

        return $this->marketing_metrics[$key] ?? $default;
    }

    public function setSalesMetric($key, $value)
    {
        $metrics = $this->sales_metrics ?? [];
        $metrics[$key] = $value;
        $this->sales_metrics = $metrics;
        $this->save();
    }

    public function setOrderMetric($key, $value)
    {
        $metrics = $this->order_metrics ?? [];
        $metrics[$key] = $value;
        $this->order_metrics = $metrics;
        $this->save();
    }

    public function setCustomerMetric($key, $value)
    {
        $metrics = $this->customer_metrics ?? [];
        $metrics[$key] = $value;
        $this->customer_metrics = $metrics;
        $this->save();
    }

    public function setProductMetric($key, $value)
    {
        $metrics = $this->product_metrics ?? [];
        $metrics[$key] = $value;
        $this->product_metrics = $metrics;
        $this->save();
    }

    public function setStaffMetric($key, $value)
    {
        $metrics = $this->staff_metrics ?? [];
        $metrics[$key] = $value;
        $this->staff_metrics = $metrics;
        $this->save();
    }

    public function setReviewMetric($key, $value)
    {
        $metrics = $this->review_metrics ?? [];
        $metrics[$key] = $value;
        $this->review_metrics = $metrics;
        $this->save();
    }

    public function setLoyaltyMetric($key, $value)
    {
        $metrics = $this->loyalty_metrics ?? [];
        $metrics[$key] = $value;
        $this->loyalty_metrics = $metrics;
        $this->save();
    }

    public function setFinancialMetric($key, $value)
    {
        $metrics = $this->financial_metrics ?? [];
        $metrics[$key] = $value;
        $this->financial_metrics = $metrics;
        $this->save();
    }

    public function setOperationalMetric($key, $value)
    {
        $metrics = $this->operational_metrics ?? [];
        $metrics[$key] = $value;
        $this->operational_metrics = $metrics;
        $this->save();
    }

    public function setMarketingMetric($key, $value)
    {
        $metrics = $this->marketing_metrics ?? [];
        $metrics[$key] = $value;
        $this->marketing_metrics = $metrics;
        $this->save();
    }

    public function updateMetrics(array $metrics)
    {
        foreach ($metrics as $category => $values) {
            if (is_array($values)) {
                foreach ($values as $key => $value) {
                    $method = 'set' . ucfirst($category) . 'Metric';
                    if (method_exists($this, $method)) {
                        $this->$method($key, $value);
                    }
                }
            }
        }
    }

    public function getTotalRevenue()
    {
        return $this->getSalesMetric('total_revenue', 0);
    }

    public function getTotalOrders()
    {
        return $this->getOrderMetric('total_orders', 0);
    }

    public function getAverageOrderValue()
    {
        return $this->getOrderMetric('average_order_value', 0);
    }

    public function getNewCustomers()
    {
        return $this->getCustomerMetric('new_customers', 0);
    }

    public function getReturningCustomers()
    {
        return $this->getCustomerMetric('returning_customers', 0);
    }

    public function getAverageRating()
    {
        return $this->getReviewMetric('average_rating', 0);
    }

    public function getTotalReviews()
    {
        return $this->getReviewMetric('total_reviews', 0);
    }

    public function getLoyaltyPointsIssued()
    {
        return $this->getLoyaltyMetric('points_issued', 0);
    }

    public function getLoyaltyPointsRedeemed()
    {
        return $this->getLoyaltyMetric('points_redeemed', 0);
    }

    public function getConversionRate()
    {
        return $this->getMarketingMetric('conversion_rate', 0);
    }

    public function getBounceRate()
    {
        return $this->getMarketingMetric('bounce_rate', 0);
    }

    public function getAverageSessionDuration()
    {
        return $this->getMarketingMetric('average_session_duration', 0);
    }

    public function getTotalPageViews()
    {
        return $this->getMarketingMetric('total_page_views', 0);
    }

    public function getUniqueVisitors()
    {
        return $this->getMarketingMetric('unique_visitors', 0);
    }

    public function getTopProducts()
    {
        return $this->getProductMetric('top_products', []);
    }

    public function getTopCategories()
    {
        return $this->getProductMetric('top_categories', []);
    }

    public function getStaffPerformance()
    {
        return $this->getStaffMetric('performance', []);
    }

    public function getOperationalEfficiency()
    {
        return $this->getOperationalMetric('efficiency', []);
    }

    public function getFinancialSummary()
    {
        return $this->getFinancialMetric('summary', []);
    }
} 