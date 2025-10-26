<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Review;
use App\Models\CustomerSegment;
use App\Models\CustomerTag;
use App\Models\CustomerNote;
use App\Models\LoyaltyTransaction;
use App\Models\LoyaltyWallet;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BusinessCustomerService
{
    /**
     * Get customers
     */
    public function getCustomers(int $businessId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Customer::where('business_id', $businessId)
            ->with(['loyaltyWallet', 'tags', 'segments']);

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('phone', 'like', '%' . $filters['search'] . '%');
            });
        }

        if (isset($filters['segment'])) {
            $query->whereHas('segments', function ($q) use ($filters) {
                $q->where('id', $filters['segment']);
            });
        }

        if (isset($filters['tag'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('tag', $filters['tag']);
            });
        }

        if (isset($filters['loyalty_tier'])) {
            $query->whereHas('loyaltyWallet', function ($q) use ($filters) {
                $q->where('tier', $filters['loyalty_tier']);
            });
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer
     */
    public function getCustomer(int $businessId, int $customerId): ?Customer
    {
        return Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->with(['loyaltyWallet', 'tags', 'segments', 'notes'])
            ->first();
    }

    /**
     * Update customer
     */
    public function updateCustomer(int $businessId, int $customerId, array $data): ?Customer
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return null;
        }

        $customer->update(array_filter($data, function ($value) {
            return $value !== null;
        }));

        return $customer->fresh(['loyaltyWallet', 'tags', 'segments']);
    }

    /**
     * Get customer orders
     */
    public function getCustomerOrders(int $businessId, int $customerId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return Order::where('business_id', $businessId)
            ->where('customer_id', $customerId)
            ->with(['items', 'status', 'payment'])
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when(isset($filters['date_from']), function ($query) use ($filters) {
                $query->where('created_at', '>=', $filters['date_from']);
            })
            ->when(isset($filters['date_to']), function ($query) use ($filters) {
                $query->where('created_at', '<=', $filters['date_to']);
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer loyalty information
     */
    public function getCustomerLoyalty(int $businessId, int $customerId): ?array
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->with(['loyaltyWallet'])
            ->first();

        if (!$customer) {
            return null;
        }

        $wallet = $customer->loyaltyWallet;

        return [
            'points_balance' => $wallet->points_balance,
            'tier' => $wallet->tier,
            'tier_name' => $wallet->tier_name,
            'points_to_next_tier' => $wallet->points_to_next_tier,
            'lifetime_points' => $wallet->lifetime_points,
            'member_since' => $wallet->created_at,
        ];
    }

    /**
     * Update customer loyalty
     */
    public function updateCustomerLoyalty(int $businessId, int $customerId, array $data): ?array
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->with(['loyaltyWallet'])
            ->first();

        if (!$customer) {
            return null;
        }

        DB::beginTransaction();

        try {
            $wallet = $customer->loyaltyWallet;
            $wallet->update([
                'tier' => $data['tier'],
                'points_balance' => $data['points_balance'] ?? $wallet->points_balance,
            ]);

            // Create transaction record
            if (isset($data['points_adjustment'])) {
                LoyaltyTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'adjustment',
                    'points' => $data['points_adjustment'],
                    'description' => $data['adjustment_reason'] ?? 'Manual adjustment',
                ]);
            }

            DB::commit();
            return $this->getCustomerLoyalty($businessId, $customerId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get customer loyalty transactions
     */
    public function getCustomerLoyaltyTransactions(int $businessId, int $customerId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return LoyaltyTransaction::whereHas('wallet', function ($query) use ($businessId, $customerId) {
            $query->where('business_id', $businessId)
                ->where('customer_id', $customerId);
        })
            ->when(isset($filters['type']), function ($query) use ($filters) {
                $query->where('type', $filters['type']);
            })
            ->when(isset($filters['date_from']), function ($query) use ($filters) {
                $query->where('created_at', '>=', $filters['date_from']);
            })
            ->when(isset($filters['date_to']), function ($query) use ($filters) {
                $query->where('created_at', '<=', $filters['date_to']);
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer reviews
     */
    public function getCustomerReviews(int $businessId, int $customerId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return Review::where('business_id', $businessId)
            ->where('customer_id', $customerId)
            ->when(isset($filters['rating']), function ($query) use ($filters) {
                $query->where('rating', $filters['rating']);
            })
            ->when(isset($filters['date_from']), function ($query) use ($filters) {
                $query->where('created_at', '>=', $filters['date_from']);
            })
            ->when(isset($filters['date_to']), function ($query) use ($filters) {
                $query->where('created_at', '<=', $filters['date_to']);
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get customer statistics
     */
    public function getCustomerStatistics(int $businessId, int $customerId): ?array
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return null;
        }

        $orders = Order::where('business_id', $businessId)
            ->where('customer_id', $customerId);

        $totalOrders = $orders->count();
        $totalSpent = $orders->sum('total');
        $averageOrderValue = $totalOrders > 0 ? $totalSpent / $totalOrders : 0;

        $lastOrder = $orders->latest()->first();
        $firstOrder = $orders->oldest()->first();

        return [
            'total_orders' => $totalOrders,
            'total_spent' => $totalSpent,
            'average_order_value' => $averageOrderValue,
            'last_order_date' => $lastOrder ? $lastOrder->created_at : null,
            'first_order_date' => $firstOrder ? $firstOrder->created_at : null,
            'days_since_last_order' => $lastOrder ? Carbon::now()->diffInDays($lastOrder->created_at) : null,
            'customer_since' => $customer->created_at,
        ];
    }

    /**
     * Get customer segments
     */
    public function getCustomerSegments(int $businessId): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerSegment::where('business_id', $businessId)
            ->withCount('customers')
            ->get();
    }

    /**
     * Create customer segment
     */
    public function createCustomerSegment(int $businessId, array $data): CustomerSegment
    {
        return CustomerSegment::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'criteria' => $data['criteria'],
        ]);
    }

    /**
     * Update customer segment
     */
    public function updateCustomerSegment(int $businessId, int $segmentId, array $data): ?CustomerSegment
    {
        $segment = CustomerSegment::where('business_id', $businessId)
            ->where('id', $segmentId)
            ->first();

        if (!$segment) {
            return null;
        }

        $segment->update(array_filter($data, function ($value) {
            return $value !== null;
        }));

        return $segment;
    }

    /**
     * Delete customer segment
     */
    public function deleteCustomerSegment(int $businessId, int $segmentId): array
    {
        $segment = CustomerSegment::where('business_id', $businessId)
            ->where('id', $segmentId)
            ->first();

        if (!$segment) {
            return [
                'success' => false,
                'message' => 'Segment not found',
            ];
        }

        $segment->delete();

        return [
            'success' => true,
            'message' => 'Segment deleted successfully',
        ];
    }

    /**
     * Get customer tags
     */
    public function getCustomerTags(int $businessId): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerTag::where('business_id', $businessId)
            ->select('tag')
            ->distinct()
            ->get();
    }

    /**
     * Add customer tag
     */
    public function addCustomerTag(int $businessId, int $customerId, string $tag): array
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Customer not found',
            ];
        }

        CustomerTag::create([
            'business_id' => $businessId,
            'customer_id' => $customerId,
            'tag' => $tag,
        ]);

        return [
            'success' => true,
            'tags' => $customer->tags()->pluck('tag'),
        ];
    }

    /**
     * Remove customer tag
     */
    public function removeCustomerTag(int $businessId, int $customerId, string $tag): array
    {
        $customer = Customer::where('business_id', $businessId)
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Customer not found',
            ];
        }

        CustomerTag::where('business_id', $businessId)
            ->where('customer_id', $customerId)
            ->where('tag', $tag)
            ->delete();

        return [
            'success' => true,
            'tags' => $customer->tags()->pluck('tag'),
        ];
    }

    /**
     * Get customer notes
     */
    public function getCustomerNotes(int $businessId, int $customerId): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerNote::where('business_id', $businessId)
            ->where('customer_id', $customerId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Add customer note
     */
    public function addCustomerNote(int $businessId, int $customerId, array $data): CustomerNote
    {
        return CustomerNote::create([
            'business_id' => $businessId,
            'customer_id' => $customerId,
            'note' => $data['note'],
            'is_private' => $data['is_private'] ?? false,
        ]);
    }
} 