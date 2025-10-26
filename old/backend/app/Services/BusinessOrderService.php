<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderStatus;
use App\Models\OrderFulfillment;
use App\Models\OrderPayment;
use App\Models\OrderShipping;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Events\OrderStatusUpdated;
use App\Events\OrderFulfillmentUpdated;
use App\Events\OrderCancelled;
use App\Events\OrderRefunded;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BusinessOrderService
{
    /**
     * Get orders
     */
    public function getOrders(int $businessId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Order::where('business_id', $businessId)
            ->with(['items', 'customer', 'status', 'fulfillment', 'shipping', 'payment']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('order_number', 'like', '%' . $filters['search'] . '%')
                    ->orWhereHas('customer', function ($q) use ($filters) {
                        $q->where('name', 'like', '%' . $filters['search'] . '%')
                            ->orWhere('email', 'like', '%' . $filters['search'] . '%');
                    });
            });
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get order
     */
    public function getOrder(int $businessId, int $orderId): ?Order
    {
        return Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->with(['items', 'customer', 'status', 'fulfillment', 'shipping', 'payment', 'notes'])
            ->first();
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(int $businessId, int $orderId, array $data): ?Order
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        DB::beginTransaction();

        try {
            $order->update([
                'status' => $data['status'],
                'status_notes' => $data['notes'] ?? null,
            ]);

            // Create status history
            OrderStatus::create([
                'order_id' => $order->id,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Trigger event
            event(new OrderStatusUpdated($order));

            DB::commit();
            return $order->fresh(['status']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update order fulfillment
     */
    public function updateOrderFulfillment(int $businessId, int $orderId, array $data): ?Order
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        DB::beginTransaction();

        try {
            // Update fulfillment
            $fulfillment = $order->fulfillment()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'status' => $data['status'],
                    'tracking_number' => $data['tracking_number'] ?? null,
                    'shipping_carrier' => $data['shipping_carrier'] ?? null,
                    'estimated_delivery' => $data['estimated_delivery'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]
            );

            // Create fulfillment history
            OrderFulfillment::create([
                'order_id' => $order->id,
                'status' => $data['status'],
                'tracking_number' => $data['tracking_number'] ?? null,
                'shipping_carrier' => $data['shipping_carrier'] ?? null,
                'estimated_delivery' => $data['estimated_delivery'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Trigger event
            event(new OrderFulfillmentUpdated($order));

            DB::commit();
            return $order->fresh(['fulfillment']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel order
     */
    public function cancelOrder(int $businessId, int $orderId, string $reason): ?Order
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        if ($order->status === 'cancelled') {
            return $order;
        }

        DB::beginTransaction();

        try {
            // Update order status
            $order->update([
                'status' => 'cancelled',
                'status_notes' => $reason,
            ]);

            // Create status history
            OrderStatus::create([
                'order_id' => $order->id,
                'status' => 'cancelled',
                'notes' => $reason,
            ]);

            // Restore product inventory
            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    ProductVariant::where('id', $item->variant_id)
                        ->increment('stock', $item->quantity);
                } else {
                    Product::where('id', $item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }

            // Trigger event
            event(new OrderCancelled($order));

            DB::commit();
            return $order->fresh(['status', 'items']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Refund order
     */
    public function refundOrder(int $businessId, int $orderId, array $data): ?Order
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        DB::beginTransaction();

        try {
            // Create refund record
            $refund = OrderPayment::create([
                'order_id' => $order->id,
                'type' => 'refund',
                'amount' => $data['amount'],
                'payment_method' => $order->payment->payment_method,
                'transaction_id' => $data['transaction_id'] ?? null,
                'notes' => $data['reason'],
            ]);

            // Update order status if full refund
            if ($data['amount'] >= $order->total) {
                $order->update(['status' => 'refunded']);
                
                OrderStatus::create([
                    'order_id' => $order->id,
                    'status' => 'refunded',
                    'notes' => $data['reason'],
                ]);
            }

            // Restore product inventory for refunded items
            if (isset($data['items'])) {
                foreach ($data['items'] as $item) {
                    $orderItem = OrderItem::find($item['id']);
                    if ($orderItem) {
                        if ($orderItem->variant_id) {
                            ProductVariant::where('id', $orderItem->variant_id)
                                ->increment('stock', $item['quantity']);
                        } else {
                            Product::where('id', $orderItem->product_id)
                                ->increment('stock', $item['quantity']);
                        }
                    }
                }
            }

            // Trigger event
            event(new OrderRefunded($order, $refund));

            DB::commit();
            return $order->fresh(['status', 'payment']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get order statistics
     */
    public function getOrderStatistics(int $businessId, string $period = 'today'): array
    {
        $query = Order::where('business_id', $businessId);

        switch ($period) {
            case 'today':
                $query->whereDate('created_at', Carbon::today());
                break;
            case 'week':
                $query->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
                break;
            case 'year':
                $query->whereBetween('created_at', [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()]);
                break;
        }

        return [
            'total_orders' => $query->count(),
            'total_revenue' => $query->sum('total'),
            'average_order_value' => $query->avg('total'),
            'status_distribution' => $query->groupBy('status')
                ->select('status', DB::raw('count(*) as count'))
                ->get(),
        ];
    }

    /**
     * Get order timeline
     */
    public function getOrderTimeline(int $businessId, int $orderId): ?array
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        $timeline = [];

        // Add status changes
        foreach ($order->status()->orderBy('created_at')->get() as $status) {
            $timeline[] = [
                'type' => 'status',
                'status' => $status->status,
                'notes' => $status->notes,
                'created_at' => $status->created_at,
            ];
        }

        // Add fulfillment updates
        foreach ($order->fulfillment()->orderBy('created_at')->get() as $fulfillment) {
            $timeline[] = [
                'type' => 'fulfillment',
                'status' => $fulfillment->status,
                'tracking_number' => $fulfillment->tracking_number,
                'shipping_carrier' => $fulfillment->shipping_carrier,
                'created_at' => $fulfillment->created_at,
            ];
        }

        // Add payment events
        foreach ($order->payment()->orderBy('created_at')->get() as $payment) {
            $timeline[] = [
                'type' => 'payment',
                'type' => $payment->type,
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'created_at' => $payment->created_at,
            ];
        }

        // Sort timeline by date
        usort($timeline, function ($a, $b) {
            return strtotime($a['created_at']) - strtotime($b['created_at']);
        });

        return $timeline;
    }

    /**
     * Get order notes
     */
    public function getOrderNotes(int $businessId, int $orderId): ?\Illuminate\Database\Eloquent\Collection
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        return $order->notes()
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Add order note
     */
    public function addOrderNote(int $businessId, int $orderId, array $data): ?OrderNote
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        return OrderNote::create([
            'order_id' => $order->id,
            'note' => $data['note'],
            'is_private' => $data['is_private'] ?? false,
        ]);
    }

    /**
     * Get fulfillment options
     */
    public function getFulfillmentOptions(int $businessId): array
    {
        // TODO: Implement integration with shipping carriers
        return [
            [
                'id' => 'standard',
                'name' => 'Standard Shipping',
                'description' => '3-5 business days',
                'price' => 5.99,
            ],
            [
                'id' => 'express',
                'name' => 'Express Shipping',
                'description' => '1-2 business days',
                'price' => 12.99,
            ],
        ];
    }

    /**
     * Get shipping rates
     */
    public function getShippingRates(int $businessId, int $orderId): ?array
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        // TODO: Implement integration with shipping carriers
        return [
            [
                'id' => 'standard',
                'name' => 'Standard Shipping',
                'description' => '3-5 business days',
                'price' => 5.99,
            ],
            [
                'id' => 'express',
                'name' => 'Express Shipping',
                'description' => '1-2 business days',
                'price' => 12.99,
            ],
        ];
    }

    /**
     * Update order shipping
     */
    public function updateOrderShipping(int $businessId, int $orderId, array $data): ?Order
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        DB::beginTransaction();

        try {
            $shipping = $order->shipping()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'shipping_method' => $data['shipping_method'],
                    'tracking_number' => $data['tracking_number'] ?? null,
                    'estimated_delivery' => $data['estimated_delivery'] ?? null,
                ]
            );

            DB::commit();
            return $order->fresh(['shipping']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get order payment information
     */
    public function getOrderPaymentInfo(int $businessId, int $orderId): ?array
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        return [
            'payment_method' => $order->payment->payment_method,
            'transaction_id' => $order->payment->transaction_id,
            'amount' => $order->payment->amount,
            'status' => $order->payment->status,
            'created_at' => $order->payment->created_at,
        ];
    }

    /**
     * Process order payment
     */
    public function processOrderPayment(int $businessId, int $orderId, array $data): ?array
    {
        $order = Order::where('business_id', $businessId)
            ->where('id', $orderId)
            ->first();

        if (!$order) {
            return null;
        }

        DB::beginTransaction();

        try {
            $payment = OrderPayment::create([
                'order_id' => $order->id,
                'type' => 'payment',
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'transaction_id' => $data['transaction_id'] ?? null,
                'status' => 'completed',
            ]);

            DB::commit();
            return [
                'payment_id' => $payment->id,
                'status' => 'completed',
                'amount' => $payment->amount,
                'created_at' => $payment->created_at,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
} 