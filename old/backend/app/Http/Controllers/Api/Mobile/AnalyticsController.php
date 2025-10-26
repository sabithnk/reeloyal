<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\AnalyticsResource;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends BaseController
{
    /**
     * Get sales analytics
     */
    public function sales(Request $request, Business $business)
    {
        try {
            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.sales.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                $query = $business->orders()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->where('status', 'completed');

                $sales = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total_orders'),
                    DB::raw('SUM(total) as total_sales'),
                    DB::raw('AVG(total) as average_order_value')
                )
                ->groupBy('date')
                ->get();

                $byCategory = $business->orders()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->where('status', 'completed')
                    ->join('order_items', 'orders.id', '=', 'order_items.order_id')
                    ->join('products', 'order_items.product_id', '=', 'products.id')
                    ->join('product_categories', 'products.category_id', '=', 'product_categories.id')
                    ->select(
                        'product_categories.name as category',
                        DB::raw('COUNT(DISTINCT orders.id) as total_orders'),
                        DB::raw('SUM(order_items.subtotal) as total_sales')
                    )
                    ->groupBy('product_categories.id', 'product_categories.name')
                    ->get();

                $byPaymentMethod = $business->orders()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->where('status', 'completed')
                    ->select(
                        'payment_method',
                        DB::raw('COUNT(*) as total_orders'),
                        DB::raw('SUM(total) as total_sales')
                    )
                    ->groupBy('payment_method')
                    ->get();

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'summary' => [
                        'total_orders' => $sales->sum('total_orders'),
                        'total_sales' => $sales->sum('total_sales'),
                        'average_order_value' => $sales->avg('average_order_value'),
                    ],
                    'by_date' => $sales,
                    'by_category' => $byCategory,
                    'by_payment_method' => $byPaymentMethod,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Sales analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving sales analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get customer analytics
     */
    public function customers(Request $request, Business $business)
    {
        try {
            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.customers.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                $query = $business->customers()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date]);

                $customers = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as new_customers')
                )
                ->groupBy('date')
                ->get();

                $byLocation = $business->customers()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->join('users', 'customers.user_id', '=', 'users.id')
                    ->select(
                        'users.city',
                        'users.state',
                        'users.country',
                        DB::raw('COUNT(*) as total_customers')
                    )
                    ->groupBy('users.city', 'users.state', 'users.country')
                    ->get();

                $retention = $business->customers()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->withCount(['orders' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
                    }])
                    ->get()
                    ->groupBy(function ($customer) {
                        return $customer->orders_count > 0 ? 'returning' : 'new';
                    })
                    ->map(function ($group) {
                        return $group->count();
                    });

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'summary' => [
                        'total_customers' => $customers->sum('new_customers'),
                        'new_customers' => $retention['new'] ?? 0,
                        'returning_customers' => $retention['returning'] ?? 0,
                        'retention_rate' => $retention['returning'] ? ($retention['returning'] / ($retention['new'] + $retention['returning'])) * 100 : 0,
                    ],
                    'by_date' => $customers,
                    'by_location' => $byLocation,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Customer analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving customer analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get product analytics
     */
    public function products(Request $request, Business $business)
    {
        try {
            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.products.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                $query = $business->products()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date]);

                $products = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total_products'),
                    DB::raw('SUM(stock_quantity) as total_stock')
                )
                ->groupBy('date')
                ->get();

                $byCategory = $business->products()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->join('product_categories', 'products.category_id', '=', 'product_categories.id')
                    ->select(
                        'product_categories.name as category',
                        DB::raw('COUNT(*) as total_products'),
                        DB::raw('SUM(stock_quantity) as total_stock')
                    )
                    ->groupBy('product_categories.id', 'product_categories.name')
                    ->get();

                $topSelling = $business->products()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->withCount(['orderItems' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
                    }])
                    ->withSum(['orderItems' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
                    }], 'subtotal')
                    ->orderBy('order_items_count', 'desc')
                    ->take(10)
                    ->get();

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'summary' => [
                        'total_products' => $products->sum('total_products'),
                        'total_stock' => $products->sum('total_stock'),
                        'out_of_stock' => $business->products()->where('stock_quantity', 0)->count(),
                    ],
                    'by_date' => $products,
                    'by_category' => $byCategory,
                    'top_selling' => $topSelling,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Product analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving product analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get staff performance analytics
     */
    public function staff(Request $request, Business $business)
    {
        try {
            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.staff.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                $query = $business->staff()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date]);

                $staff = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total_staff')
                )
                ->groupBy('date')
                ->get();

                $byRole = $business->staff()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->select(
                        'role',
                        DB::raw('COUNT(*) as total_staff')
                    )
                    ->groupBy('role')
                    ->get();

                $performance = $business->staff()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->withCount(['orders' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
                    }])
                    ->withSum(['orders' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date]);
                    }], 'total')
                    ->withAvg('reviews', 'rating')
                    ->get();

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'summary' => [
                        'total_staff' => $staff->sum('total_staff'),
                        'active_staff' => $business->staff()->where('status', 'active')->count(),
                    ],
                    'by_date' => $staff,
                    'by_role' => $byRole,
                    'performance' => $performance,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Staff analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving staff analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get loyalty program analytics
     */
    public function loyalty(Request $request, Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.loyalty.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                $query = $business->loyaltyProgram->members()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date]);

                $members = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as new_members')
                )
                ->groupBy('date')
                ->get();

                $byTier = $business->loyaltyProgram->members()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->join('loyalty_tiers', 'loyalty_members.tier_id', '=', 'loyalty_tiers.id')
                    ->select(
                        'loyalty_tiers.name as tier',
                        DB::raw('COUNT(*) as total_members')
                    )
                    ->groupBy('loyalty_tiers.id', 'loyalty_tiers.name')
                    ->get();

                $points = $business->loyaltyProgram->members()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->withSum(['transactions' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date])
                            ->where('type', 'earn');
                    }], 'points')
                    ->withSum(['transactions' => function ($query) use ($request) {
                        $query->whereBetween('created_at', [$request->start_date, $request->end_date])
                            ->where('type', 'redeem');
                    }], 'points')
                    ->get();

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'summary' => [
                        'total_members' => $members->sum('new_members'),
                        'active_members' => $business->loyaltyProgram->members()->where('status', 'active')->count(),
                        'total_points_earned' => $points->sum('transactions_sum_points'),
                        'total_points_redeemed' => $points->sum('transactions_sum_points'),
                    ],
                    'by_date' => $members,
                    'by_tier' => $byTier,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Loyalty program analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving loyalty program analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get dashboard summary
     */
    public function dashboard(Request $request, Business $business)
    {
        try {
            $request->validate([
                'period' => 'required|in:daily,weekly,monthly,yearly',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $cacheKey = "business.{$business->id}.dashboard.{$request->period}.{$request->start_date}.{$request->end_date}";

            $analytics = Cache::remember($cacheKey, 3600, function () use ($business, $request) {
                // Sales metrics
                $sales = $business->orders()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->where('status', 'completed')
                    ->select(
                        DB::raw('COUNT(*) as total_orders'),
                        DB::raw('SUM(total) as total_sales'),
                        DB::raw('AVG(total) as average_order_value')
                    )
                    ->first();

                // Customer metrics
                $customers = $business->customers()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->select(
                        DB::raw('COUNT(*) as total_customers'),
                        DB::raw('COUNT(DISTINCT user_id) as unique_customers')
                    )
                    ->first();

                // Product metrics
                $products = $business->products()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->select(
                        DB::raw('COUNT(*) as total_products'),
                        DB::raw('SUM(stock_quantity) as total_stock'),
                        DB::raw('COUNT(CASE WHEN stock_quantity = 0 THEN 1 END) as out_of_stock')
                    )
                    ->first();

                // Review metrics
                $reviews = $business->reviews()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->select(
                        DB::raw('COUNT(*) as total_reviews'),
                        DB::raw('AVG(rating) as average_rating')
                    )
                    ->first();

                // Loyalty metrics
                $loyalty = $business->has_loyalty_program ? $business->loyaltyProgram->members()
                    ->whereBetween('created_at', [$request->start_date, $request->end_date])
                    ->select(
                        DB::raw('COUNT(*) as total_members'),
                        DB::raw('SUM(points) as total_points')
                    )
                    ->first() : null;

                return [
                    'period' => [
                        'type' => $request->period,
                        'start_date' => $request->start_date,
                        'end_date' => $request->end_date,
                    ],
                    'sales' => [
                        'total_orders' => $sales->total_orders,
                        'total_sales' => $sales->total_sales,
                        'average_order_value' => $sales->average_order_value,
                    ],
                    'customers' => [
                        'total_customers' => $customers->total_customers,
                        'unique_customers' => $customers->unique_customers,
                    ],
                    'products' => [
                        'total_products' => $products->total_products,
                        'total_stock' => $products->total_stock,
                        'out_of_stock' => $products->out_of_stock,
                    ],
                    'reviews' => [
                        'total_reviews' => $reviews->total_reviews,
                        'average_rating' => $reviews->average_rating,
                    ],
                    'loyalty' => $loyalty ? [
                        'total_members' => $loyalty->total_members,
                        'total_points' => $loyalty->total_points,
                    ] : null,
                ];
            });

            return $this->sendResponse(
                $analytics,
                'Dashboard analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving dashboard analytics: ' . $e->getMessage());
        }
    }
} 