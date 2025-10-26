<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $query = Auth::user()->orders()
                ->with(['items.product', 'items.variant', 'shippingAddress', 'billingAddress'])
                ->latest();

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

            $orders = $query->paginate(10);

            return $this->sendPaginatedResponse(
                OrderResource::collection($orders),
                'Orders retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving orders: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'shipping_address_id' => 'required|exists:addresses,id',
                'billing_address_id' => 'required|exists:addresses,id',
                'payment_method_id' => 'required|exists:payment_methods,id',
                'coupon_code' => 'nullable|string|max:50',
                'notes' => 'nullable|string|max:500',
            ]);

            $user = Auth::user();
            $cart = $user->cart;

            if (!$cart || $cart->items->isEmpty()) {
                return $this->sendError('Cart is empty');
            }

            // Verify addresses and payment method belong to user
            $this->authorize('view', $user->addresses()->findOrFail($request->shipping_address_id));
            $this->authorize('view', $user->addresses()->findOrFail($request->billing_address_id));
            $this->authorize('view', $user->paymentMethods()->findOrFail($request->payment_method_id));

            DB::beginTransaction();

            try {
                // Create order
                $order = $user->orders()->create([
                    'shipping_address_id' => $request->shipping_address_id,
                    'billing_address_id' => $request->billing_address_id,
                    'payment_method_id' => $request->payment_method_id,
                    'coupon_code' => $request->coupon_code,
                    'notes' => $request->notes,
                    'status' => 'pending',
                    'payment_status' => 'pending',
                ]);

                // Add items from cart
                foreach ($cart->items as $item) {
                    $order->items()->create([
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'subtotal' => $item->price * $item->quantity,
                    ]);

                    // Update stock
                    if ($item->variant_id) {
                        $item->variant->decrement('stock_quantity', $item->quantity);
                    } else {
                        $item->product->decrement('stock_quantity', $item->quantity);
                    }
                }

                // Calculate totals
                $subtotal = $order->items->sum('subtotal');
                $tax = $subtotal * 0.1; // 10% tax
                $shipping_fee = 10; // Fixed shipping fee
                $discount = 0; // TODO: Calculate discount if coupon is applied

                $order->update([
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_fee' => $shipping_fee,
                    'discount' => $discount,
                    'total' => $subtotal + $tax + $shipping_fee - $discount,
                ]);

                // Clear cart
                $cart->items()->delete();

                DB::commit();

                return $this->sendResponse(
                    new OrderResource($order->load(['items.product', 'items.variant', 'shippingAddress', 'billingAddress'])),
                    'Order placed successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error placing order: ' . $e->getMessage());
        }
    }

    public function show(Order $order)
    {
        try {
            $this->authorize('view', $order);

            return $this->sendResponse(
                new OrderResource($order->load(['items.product', 'items.variant', 'shippingAddress', 'billingAddress'])),
                'Order retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving order: ' . $e->getMessage());
        }
    }

    public function cancel(Order $order)
    {
        try {
            $this->authorize('update', $order);

            if ($order->status !== 'pending') {
                return $this->sendError('Order cannot be cancelled');
            }

            DB::beginTransaction();

            try {
                // Restore stock
                foreach ($order->items as $item) {
                    if ($item->variant_id) {
                        $item->variant->increment('stock_quantity', $item->quantity);
                    } else {
                        $item->product->increment('stock_quantity', $item->quantity);
                    }
                }

                $order->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);

                DB::commit();

                return $this->sendResponse(
                    new OrderResource($order->load(['items.product', 'items.variant', 'shippingAddress', 'billingAddress'])),
                    'Order cancelled successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error cancelling order: ' . $e->getMessage());
        }
    }

    public function track(Order $order)
    {
        try {
            $this->authorize('view', $order);

            // TODO: Implement order tracking logic

            return $this->sendResponse(
                [
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'tracking_number' => $order->tracking_number,
                    'estimated_delivery' => $order->estimated_delivery,
                    'current_location' => $order->current_location,
                    'tracking_history' => $order->tracking_history,
                ],
                'Order tracking information retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving order tracking: ' . $e->getMessage());
        }
    }
} 