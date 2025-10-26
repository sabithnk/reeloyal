<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessAnalyticsResource;
use App\Models\Business;
use App\Models\BusinessAnalytics;
use App\Services\BusinessAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class BusinessAnalyticsController extends Controller
{
    protected $analyticsService;

    public function __construct(BusinessAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    public function index(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        return BusinessAnalyticsResource::collection($analytics);
    }

    public function sales(Request $request, Business $business)
    {
        $request->validate([
            'period' => 'required|string|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $cacheKey = "sales_analytics_{$business->id}_{$request->period}_{$request->start_date}_{$request->end_date}";
        
        $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
            return $business->analytics()
                ->where('type', 'sales')
                ->whereBetween('date', [$request->start_date, $request->end_date])
                ->get()
                ->groupBy(function ($item) use ($request) {
                    return $this->formatDate($item->date, $request->period);
                })
                ->map(function ($items) {
                    return [
                        'total_sales' => $items->sum('total_sales'),
                        'total_orders' => $items->sum('total_orders'),
                        'average_order_value' => $items->avg('average_order_value'),
                        'top_products' => $items->pluck('top_products')->flatten(1)->unique('id')->take(5),
                        'payment_methods' => $items->pluck('payment_methods')->flatten(1)->groupBy('method')
                            ->map(function ($methods) {
                                return [
                                    'count' => $methods->sum('count'),
                                    'amount' => $methods->sum('amount')
                                ];
                            })
                    ];
                });
        });

        return response()->json($analytics);
    }

    public function orders(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        $orderData = $analytics->map(function ($analytic) {
            return [
                'date' => $analytic->date,
                'total_orders' => $analytic->getOrderMetric('total_orders'),
                'average_order_value' => $analytic->getOrderMetric('average_order_value'),
                'orders_by_status' => $analytic->getOrderMetric('orders_by_status'),
                'orders_by_channel' => $analytic->getOrderMetric('orders_by_channel'),
                'orders_by_payment_method' => $analytic->getOrderMetric('orders_by_payment_method'),
                'orders_by_shipping_method' => $analytic->getOrderMetric('orders_by_shipping_method'),
                'average_items_per_order' => $analytic->getOrderMetric('average_items_per_order'),
                'order_completion_rate' => $analytic->getOrderMetric('order_completion_rate')
            ];
        });

        return response()->json($orderData);
    }

    public function customers(Request $request, Business $business)
    {
        $request->validate([
            'period' => 'required|string|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $cacheKey = "customer_analytics_{$business->id}_{$request->period}_{$request->start_date}_{$request->end_date}";
        
        $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
            return $business->analytics()
                ->where('type', 'customers')
                ->whereBetween('date', [$request->start_date, $request->end_date])
                ->get()
                ->groupBy(function ($item) use ($request) {
                    return $this->formatDate($item->date, $request->period);
                })
                ->map(function ($items) {
                    return [
                        'total_customers' => $items->sum('total_customers'),
                        'new_customers' => $items->sum('new_customers'),
                        'returning_customers' => $items->sum('returning_customers'),
                        'customer_satisfaction' => $items->avg('customer_satisfaction'),
                        'top_customers' => $items->pluck('top_customers')->flatten(1)->unique('id')->take(5),
                        'customer_segments' => $items->pluck('customer_segments')->flatten(1)->groupBy('segment')
                            ->map(function ($segments) {
                                return [
                                    'count' => $segments->sum('count'),
                                    'percentage' => $segments->avg('percentage')
                                ];
                            })
                    ];
                });
        });

        return response()->json($analytics);
    }

    public function products(Request $request, Business $business)
    {
        $request->validate([
            'period' => 'required|string|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $cacheKey = "product_analytics_{$business->id}_{$request->period}_{$request->start_date}_{$request->end_date}";
        
        $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
            return $business->analytics()
                ->where('type', 'products')
                ->whereBetween('date', [$request->start_date, $request->end_date])
                ->get()
                ->groupBy(function ($item) use ($request) {
                    return $this->formatDate($item->date, $request->period);
                })
                ->map(function ($items) {
                    return [
                        'total_products' => $items->sum('total_products'),
                        'total_sales' => $items->sum('total_sales'),
                        'top_selling_products' => $items->pluck('top_selling_products')->flatten(1)->unique('id')->take(5),
                        'low_stock_products' => $items->pluck('low_stock_products')->flatten(1)->unique('id'),
                        'product_categories' => $items->pluck('product_categories')->flatten(1)->groupBy('category')
                            ->map(function ($categories) {
                                return [
                                    'count' => $categories->sum('count'),
                                    'sales' => $categories->sum('sales')
                                ];
                            })
                    ];
                });
        });

        return response()->json($analytics);
    }

    public function staff(Request $request, Business $business)
    {
        $request->validate([
            'period' => 'required|string|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $cacheKey = "staff_analytics_{$business->id}_{$request->period}_{$request->start_date}_{$request->end_date}";
        
        $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
            return $business->analytics()
                ->where('type', 'staff')
                ->whereBetween('date', [$request->start_date, $request->end_date])
                ->get()
                ->groupBy(function ($item) use ($request) {
                    return $this->formatDate($item->date, $request->period);
                })
                ->map(function ($items) {
                    return [
                        'total_staff' => $items->sum('total_staff'),
                        'active_staff' => $items->sum('active_staff'),
                        'staff_performance' => $items->pluck('staff_performance')->flatten(1)->groupBy('staff_id')
                            ->map(function ($performance) {
                                return [
                                    'orders_handled' => $performance->sum('orders_handled'),
                                    'average_order_value' => $performance->avg('average_order_value'),
                                    'customer_satisfaction' => $performance->avg('customer_satisfaction'),
                                    'attendance_rate' => $performance->avg('attendance_rate')
                                ];
                            }),
                        'top_performers' => $items->pluck('top_performers')->flatten(1)->unique('id')->take(5)
                    ];
                });
        });

        return response()->json($analytics);
    }

    public function reviews(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        $reviewData = $analytics->map(function ($analytic) {
            return [
                'date' => $analytic->date,
                'total_reviews' => $analytic->getTotalReviews(),
                'average_rating' => $analytic->getAverageRating(),
                'rating_distribution' => $analytic->getReviewMetric('rating_distribution'),
                'review_sentiment' => $analytic->getReviewMetric('review_sentiment'),
                'response_rate' => $analytic->getReviewMetric('response_rate'),
                'average_response_time' => $analytic->getReviewMetric('average_response_time'),
                'review_sources' => $analytic->getReviewMetric('review_sources')
            ];
        });

        return response()->json($reviewData);
    }

    public function loyalty(Request $request, Business $business)
    {
        $request->validate([
            'period' => 'required|string|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        $cacheKey = "loyalty_analytics_{$business->id}_{$request->period}_{$request->start_date}_{$request->end_date}";
        
        $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
            return $business->analytics()
                ->where('type', 'loyalty')
                ->whereBetween('date', [$request->start_date, $request->end_date])
                ->get()
                ->groupBy(function ($item) use ($request) {
                    return $this->formatDate($item->date, $request->period);
                })
                ->map(function ($items) {
                    return [
                        'total_members' => $items->sum('total_members'),
                        'active_members' => $items->sum('active_members'),
                        'points_earned' => $items->sum('points_earned'),
                        'points_redeemed' => $items->sum('points_redeemed'),
                        'redemption_rate' => $items->avg('redemption_rate'),
                        'top_rewards' => $items->pluck('top_rewards')->flatten(1)->unique('id')->take(5),
                        'member_segments' => $items->pluck('member_segments')->flatten(1)->groupBy('segment')
                            ->map(function ($segments) {
                                return [
                                    'count' => $segments->sum('count'),
                                    'percentage' => $segments->avg('percentage')
                                ];
                            })
                    ];
                });
        });

        return response()->json($analytics);
    }

    public function financial(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        $financialData = $analytics->map(function ($analytic) {
            return [
                'date' => $analytic->date,
                'total_revenue' => $analytic->getTotalRevenue(),
                'total_orders' => $analytic->getTotalOrders(),
                'average_order_value' => $analytic->getAverageOrderValue(),
                'financial_summary' => $analytic->getFinancialSummary(),
                'profit_margin' => $analytic->getFinancialMetric('profit_margin'),
                'operating_costs' => $analytic->getFinancialMetric('operating_costs'),
                'tax_liability' => $analytic->getFinancialMetric('tax_liability'),
                'cash_flow' => $analytic->getFinancialMetric('cash_flow')
            ];
        });

        return response()->json($financialData);
    }

    public function operational(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        $operationalData = $analytics->map(function ($analytic) {
            return [
                'date' => $analytic->date,
                'operational_efficiency' => $analytic->getOperationalEfficiency(),
                'inventory_levels' => $analytic->getOperationalMetric('inventory_levels'),
                'order_fulfillment_time' => $analytic->getOperationalMetric('order_fulfillment_time'),
                'resource_utilization' => $analytic->getOperationalMetric('resource_utilization'),
                'quality_metrics' => $analytic->getOperationalMetric('quality_metrics'),
                'waste_reduction' => $analytic->getOperationalMetric('waste_reduction'),
                'energy_consumption' => $analytic->getOperationalMetric('energy_consumption')
            ];
        });

        return response()->json($operationalData);
    }

    public function marketing(Request $request, Business $business)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'period_type' => 'required|in:daily,weekly,monthly,yearly'
        ]);

        $analytics = $business->getAnalytics(
            $request->period_type,
            $request->start_date,
            $request->end_date
        );

        $marketingData = $analytics->map(function ($analytic) {
            return [
                'date' => $analytic->date,
                'conversion_rate' => $analytic->getConversionRate(),
                'bounce_rate' => $analytic->getBounceRate(),
                'average_session_duration' => $analytic->getAverageSessionDuration(),
                'total_page_views' => $analytic->getTotalPageViews(),
                'unique_visitors' => $analytic->getUniqueVisitors(),
                'marketing_campaign_performance' => $analytic->getMarketingMetric('campaign_performance'),
                'social_media_engagement' => $analytic->getMarketingMetric('social_media_engagement'),
                'email_marketing_metrics' => $analytic->getMarketingMetric('email_marketing_metrics'),
                'advertising_roi' => $analytic->getMarketingMetric('advertising_roi')
            ];
        });

        return response()->json($marketingData);
    }

    public function summary(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'period_type' => 'required|in:daily,weekly,monthly,yearly',
            'date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $summary = $this->analyticsService->getAnalyticsSummary(
                $business,
                $request->period_type,
                Carbon::parse($request->date)
            );
            return response()->json($summary);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function trends(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'metric' => 'required|string',
            'period_type' => 'required|in:daily,weekly,monthly,yearly',
            'periods' => 'nullable|integer|min:1|max:52'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $trends = $this->analyticsService->getTrends(
                $business,
                $request->metric,
                $request->period_type,
                $request->periods ?? 12
            );
            return response()->json($trends);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function comparisons(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'period_type' => 'required|in:daily,weekly,monthly,yearly',
            'date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $comparisons = $this->analyticsService->getComparisons(
                $business,
                $request->period_type,
                Carbon::parse($request->date)
            );
            return response()->json($comparisons);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function generate(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'period_type' => 'required|in:daily,weekly,monthly,yearly',
            'date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $analytics = $this->analyticsService->generateAnalytics(
                $business,
                $request->period_type,
                Carbon::parse($request->date)
            );
            return response()->json($analytics);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function periodTypes()
    {
        return response()->json([
            'period_types' => [
                'daily' => 'Daily',
                'weekly' => 'Weekly',
                'monthly' => 'Monthly',
                'yearly' => 'Yearly'
            ]
        ]);
    }

    public function metrics()
    {
        return response()->json([
            'metrics' => [
                'sales' => [
                    'total_sales',
                    'average_order_value',
                    'total_orders',
                    'growth_rate'
                ],
                'orders' => [
                    'total_orders',
                    'completed_orders',
                    'cancelled_orders',
                    'growth_rate'
                ],
                'customers' => [
                    'new_customers',
                    'returning_customers',
                    'retention_rate',
                    'growth_rate'
                ],
                'products' => [
                    'total_products',
                    'active_products',
                    'inventory_turnover',
                    'growth_rate'
                ],
                'staff' => [
                    'total_staff',
                    'active_staff',
                    'average_performance',
                    'growth_rate'
                ],
                'reviews' => [
                    'total_reviews',
                    'average_rating',
                    'response_rate',
                    'growth_rate'
                ],
                'loyalty' => [
                    'total_members',
                    'active_members',
                    'redemption_rate',
                    'growth_rate'
                ],
                'financial' => [
                    'revenue',
                    'expenses',
                    'profit',
                    'profit_margin'
                ],
                'operational' => [
                    'operating_hours',
                    'resource_utilization',
                    'cost_per_order',
                    'efficiency_score'
                ],
                'marketing' => [
                    'campaign_performance',
                    'acquisition_cost',
                    'lifetime_value',
                    'marketing_roi'
                ]
            ]
        ]);
    }

    /**
     * Get business overview analytics
     */
    public function overview(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $overview = $this->analyticsService->getBusinessOverview(
                $business,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'status' => 'success',
                'data' => $overview
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get business overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sales analytics
     */
    public function salesAnalytics(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'group_by' => 'required|in:day,week,month,year'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $sales = $this->analyticsService->getSalesAnalytics(
                $business,
                $request->start_date,
                $request->end_date,
                $request->group_by
            );

            return response()->json([
                'status' => 'success',
                'data' => $sales
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get sales analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get customer analytics
     */
    public function customersAnalytics(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $customers = $this->analyticsService->getCustomerAnalytics(
                $business,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'status' => 'success',
                'data' => $customers
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get customer analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get product analytics
     */
    public function productsAnalytics(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'category_id' => 'nullable|exists:business_categories,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $products = $this->analyticsService->getProductAnalytics(
                $business,
                $request->start_date,
                $request->end_date,
                $request->category_id
            );

            return response()->json([
                'status' => 'success',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get product analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get staff performance analytics
     */
    public function staffPerformanceAnalytics(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'staff_id' => 'nullable|exists:business_staff,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $performance = $this->analyticsService->getStaffPerformanceAnalytics(
                $business,
                $request->start_date,
                $request->end_date,
                $request->staff_id
            );

            return response()->json([
                'status' => 'success',
                'data' => $performance
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get staff performance analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get loyalty program analytics
     */
    public function loyaltyAnalytics(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $loyalty = $this->analyticsService->getLoyaltyProgramAnalytics(
                $business,
                $request->start_date,
                $request->end_date
            );

            return response()->json([
                'status' => 'success',
                'data' => $loyalty
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get loyalty program analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export analytics report
     */
    public function export(Business $business, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:overview,sales,customers,products,staff,loyalty',
            'format' => 'required|in:csv,pdf,excel'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $report = $this->analyticsService->exportAnalyticsReport(
                $business,
                $request->start_date,
                $request->end_date,
                $request->type,
                $request->format
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'download_url' => $report
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to export analytics report',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper function to format date based on period
     */
    private function formatDate($date, $period)
    {
        switch ($period) {
            case 'daily':
                return $date->format('Y-m-d');
            case 'weekly':
                return $date->format('Y-W');
            case 'monthly':
                return $date->format('Y-m');
            case 'yearly':
                return $date->format('Y');
            default:
                return $date->format('Y-m-d');
        }
    }

    /**
     * Get dashboard summary
     */
    public function dashboard(Business $business)
    {
        $cacheKey = "dashboard_summary_{$business->id}";
        
        $summary = Cache::remember($cacheKey, 300, function () use ($business) {
            return [
                'sales' => [
                    'today' => $business->orders()
                        ->whereDate('created_at', today())
                        ->sum('total'),
                    'this_week' => $business->orders()
                        ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                        ->sum('total'),
                    'this_month' => $business->orders()
                        ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                        ->sum('total')
                ],
                'orders' => [
                    'pending' => $business->orders()
                        ->where('status', 'pending')
                        ->count(),
                    'processing' => $business->orders()
                        ->where('status', 'processing')
                        ->count(),
                    'completed' => $business->orders()
                        ->where('status', 'completed')
                        ->count()
                ],
                'customers' => [
                    'total' => $business->customers()->count(),
                    'new_today' => $business->customers()
                        ->whereDate('created_at', today())
                        ->count()
                ],
                'products' => [
                    'total' => $business->products()->count(),
                    'low_stock' => $business->products()
                        ->where('stock_quantity', '<', 10)
                        ->count()
                ],
                'reviews' => [
                    'total' => $business->reviews()->count(),
                    'average_rating' => $business->reviews()->avg('rating')
                ],
                'loyalty' => [
                    'total_members' => $business->loyalty_members()->count(),
                    'points_issued' => $business->loyalty_transactions()
                        ->where('type', 'earn')
                        ->sum('points'),
                    'points_redeemed' => abs($business->loyalty_transactions()
                        ->where('type', 'redeem')
                        ->sum('points'))
                ]
            ];
        });

        return response()->json($summary);
    }
} 