<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\OrderResource;
use App\Http\Resources\StaffResource;
use App\Models\Business;
use App\Models\BusinessStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffController extends BaseController
{
    /**
     * Get staff profile
     */
    public function profile(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            return $this->sendResponse(
                new StaffResource($staff),
                'Staff profile retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving staff profile: ' . $e->getMessage());
        }
    }

    /**
     * Update staff profile
     */
    public function updateProfile(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . Auth::id(),
                'phone' => 'required|string|max:20',
                'current_password' => 'required_with:new_password|current_password',
                'new_password' => 'nullable|min:8|confirmed',
                'avatar' => 'nullable|image|max:2048',
            ]);

            $user = Auth::user();
            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            if ($request->has('new_password')) {
                $user->update([
                    'password' => Hash::make($request->new_password),
                ]);
            }

            if ($request->hasFile('avatar')) {
                $user->update([
                    'avatar' => $request->file('avatar')->store('avatars', 'public'),
                ]);
            }

            return $this->sendResponse(
                new StaffResource($staff),
                'Staff profile updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating staff profile: ' . $e->getMessage());
        }
    }

    /**
     * Get staff orders
     */
    public function orders(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            $query = $business->orders()
                ->with(['customer', 'items.product', 'items.variant'])
                ->where('staff_id', $staff->id);

            // Apply filters
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // Apply sorting
            $query->latest();

            $orders = $query->paginate(15);

            return $this->sendPaginatedResponse(
                OrderResource::collection($orders),
                'Orders retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving orders: ' . $e->getMessage());
        }
    }

    /**
     * Get staff customers
     */
    public function customers(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            $query = $business->customers()
                ->with(['user', 'orders', 'reviews']);

            // Apply filters
            if ($request->has('search')) {
                $search = $request->search;
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            // Apply sorting
            $query->latest();

            $customers = $query->paginate(15);

            return $this->sendPaginatedResponse(
                $customers,
                'Customers retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving customers: ' . $e->getMessage());
        }
    }

    /**
     * Get staff analytics
     */
    public function analytics(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            $analytics = [
                'orders' => [
                    'total' => $staff->orders()->count(),
                    'today' => $staff->orders()->whereDate('created_at', today())->count(),
                    'this_week' => $staff->orders()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                    'this_month' => $staff->orders()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                ],
                'sales' => [
                    'total' => $staff->orders()->sum('total'),
                    'today' => $staff->orders()->whereDate('created_at', today())->sum('total'),
                    'this_week' => $staff->orders()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('total'),
                    'this_month' => $staff->orders()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total'),
                ],
                'customers' => [
                    'total' => $staff->orders()->distinct('customer_id')->count('customer_id'),
                    'new_today' => $staff->orders()->whereDate('created_at', today())->distinct('customer_id')->count('customer_id'),
                ],
                'satisfaction' => [
                    'average_rating' => $staff->reviews()->avg('rating'),
                    'total_reviews' => $staff->reviews()->count(),
                ],
            ];

            return $this->sendResponse(
                $analytics,
                'Staff analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving staff analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get staff notifications
     */
    public function notifications(Request $request, Business $business)
    {
        try {
            $staff = $business->staff()
                ->where('user_id', Auth::id())
                ->first();

            if (!$staff) {
                return $this->sendForbiddenError('You are not authorized to access this business');
            }

            $query = $business->notifications()
                ->whereHas('recipients', function ($q) use ($staff) {
                    $q->where('staff_id', $staff->id);
                });

            // Apply filters
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('read')) {
                $query->whereHas('recipients', function ($q) use ($request) {
                    $q->where('read_at', $request->read ? '!=' : '=', null);
                });
            }

            // Apply sorting
            $query->latest();

            $notifications = $query->paginate(15);

            return $this->sendPaginatedResponse(
                $notifications,
                'Notifications retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notifications: ' . $e->getMessage());
        }
    }

    /**
     * Calculate attendance rate
     */
    private function calculateAttendanceRate($staff, $startDate, $endDate)
    {
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $presentDays = $staff->attendance()
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', 'present')
            ->count();

        return $totalDays > 0 ? ($presentDays / $totalDays) * 100 : 0;
    }

    /**
     * Calculate performance metrics
     */
    private function calculatePerformanceMetrics($staff, $startDate, $endDate)
    {
        return [
            'orders_per_day' => $this->calculateOrdersPerDay($staff, $startDate, $endDate),
            'average_handling_time' => $this->calculateAverageHandlingTime($staff, $startDate, $endDate),
            'customer_retention_rate' => $this->calculateCustomerRetentionRate($staff, $startDate, $endDate),
            'upsell_rate' => $this->calculateUpsellRate($staff, $startDate, $endDate)
        ];
    }

    /**
     * Calculate orders per day
     */
    private function calculateOrdersPerDay($staff, $startDate, $endDate)
    {
        $totalDays = $startDate->diffInDays($endDate) + 1;
        $totalOrders = $staff->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        return $totalDays > 0 ? $totalOrders / $totalDays : 0;
    }

    /**
     * Calculate average handling time
     */
    private function calculateAverageHandlingTime($staff, $startDate, $endDate)
    {
        return $staff->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('completed_at')
            ->avg(DB::raw('TIMESTAMPDIFF(MINUTE, created_at, completed_at)'));
    }

    /**
     * Calculate customer retention rate
     */
    private function calculateCustomerRetentionRate($staff, $startDate, $endDate)
    {
        $totalCustomers = $staff->customers()->count();
        $returningCustomers = $staff->customers()
            ->whereHas('orders', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->whereHas('orders', function ($query) use ($startDate) {
                $query->where('created_at', '<', $startDate);
            })
            ->count();

        return $totalCustomers > 0 ? ($returningCustomers / $totalCustomers) * 100 : 0;
    }

    /**
     * Calculate upsell rate
     */
    private function calculateUpsellRate($staff, $startDate, $endDate)
    {
        $totalOrders = $staff->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $upsellOrders = $staff->orders()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('items', function ($query) {
                $query->where('quantity', '>', 1);
            })
            ->count();

        return $totalOrders > 0 ? ($upsellOrders / $totalOrders) * 100 : 0;
    }
} 