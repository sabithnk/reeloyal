<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\OrderResource;
use App\Models\Business;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends BaseController
{
    /**
     * List business orders
     */
    public function index(Request $request, Business $business)
    {
        try {
            $query = $business->orders()
                ->with(['customer', 'items.product', 'items.variant'])
                ->where('customer_id', Auth::id());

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
     * Create an order
     */
    public function store(Request $request, Business $business)
    {
        try {
            DB::beginTransaction();

            // Validate request
            $request->validate([
                'items' => 'required|array',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.variant_id' => 'nullable|exists:product_variants,id',
                'items.*.quantity' => 'required|integer|min:1',
                'payment_method' => 'required|in:card,cash,wallet',
                'delivery_method' => 'required|in:delivery,pickup,dine_in',
                'address' => 'required_if:delivery_method,delivery|array',
                'address.street' => 'required_if:delivery_method,delivery',
                'address.city' => 'required_if:delivery_method,delivery',
                'address.state' => 'required_if:delivery_method,delivery',
                'address.country' => 'required_if:delivery_method,delivery',
                'address.postal_code' => 'required_if:delivery_method,delivery',
                'notes' => 'nullable|string',
            ]);

            // Create order
            $order = $business->orders()->create([
                'customer_id' => Auth::id(),
                'status' => 'pending',
                'payment_method' => $request->payment_method,
                'delivery_method' => $request->delivery_method,
                'address' => $request->address,
                'notes' => $request->notes,
            ]);

            // Add order items
            $total = 0;
            foreach ($request->items as $item) {
                $product = $business->products()->findOrFail($item['product_id']);
                $variant = isset($item['variant_id']) ? $product->variants()->findOrFail($item['variant_id']) : null;

                $price = $variant ? $variant->price : $product->price;
                $subtotal = $price * $item['quantity'];
                $total += $subtotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $subtotal,
                ]);

                // Update stock
                if ($variant) {
                    $variant->decrement('stock_quantity', $item['quantity']);
                } else {
                    $product->decrement('stock_quantity', $item['quantity']);
                }
            }

            // Update order total
            $order->update([
                'total' => $total,
                'subtotal' => $total,
                'tax' => $total * ($business->tax_rate / 100),
                'shipping_fee' => $request->delivery_method === 'delivery' ? $business->shipping_fee : 0,
            ]);

            // Process payment
            if ($request->payment_method === 'card') {
                // Implement payment gateway integration
            }

            // Update order status
            $order->update(['status' => 'confirmed']);

            DB::commit();

            return $this->sendResponse(
                new OrderResource($order),
                'Order created successfully',
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendServerError('Error creating order: ' . $e->getMessage());
        }
    }

    /**
     * Show order details
     */
    public function show(Business $business, Order $order)
    {
        try {
            if ($order->customer_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to view this order');
            }

            $order->load(['customer', 'items.product', 'items.variant']);

            return $this->sendResponse(
                new OrderResource($order),
                'Order retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving order: ' . $e->getMessage());
        }
    }

    /**
     * Update an order
     */
    public function update(Request $request, Business $business, Order $order)
    {
        try {
            if ($order->customer_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to update this order');
            }

            if (!in_array($order->status, ['pending', 'confirmed'])) {
                return $this->sendError('Order cannot be updated in its current status');
            }

            $request->validate([
                'items' => 'required|array',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.variant_id' => 'nullable|exists:product_variants,id',
                'items.*.quantity' => 'required|integer|min:1',
                'notes' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Remove existing items and restore stock
            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    $item->variant->increment('stock_quantity', $item->quantity);
                } else {
                    $item->product->increment('stock_quantity', $item->quantity);
                }
            }
            $order->items()->delete();

            // Add new items
            $total = 0;
            foreach ($request->items as $item) {
                $product = $business->products()->findOrFail($item['product_id']);
                $variant = isset($item['variant_id']) ? $product->variants()->findOrFail($item['variant_id']) : null;

                $price = $variant ? $variant->price : $product->price;
                $subtotal = $price * $item['quantity'];
                $total += $subtotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $subtotal,
                ]);

                // Update stock
                if ($variant) {
                    $variant->decrement('stock_quantity', $item['quantity']);
                } else {
                    $product->decrement('stock_quantity', $item['quantity']);
                }
            }

            // Update order
            $order->update([
                'total' => $total,
                'subtotal' => $total,
                'tax' => $total * ($business->tax_rate / 100),
                'notes' => $request->notes,
            ]);

            DB::commit();

            return $this->sendResponse(
                new OrderResource($order),
                'Order updated successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendServerError('Error updating order: ' . $e->getMessage());
        }
    }

    /**
     * Delete an order
     */
    public function destroy(Business $business, Order $order)
    {
        try {
            if ($order->customer_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to delete this order');
            }

            if (!in_array($order->status, ['pending', 'confirmed'])) {
                return $this->sendError('Order cannot be cancelled in its current status');
            }

            DB::beginTransaction();

            // Restore stock
            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    $item->variant->increment('stock_quantity', $item->quantity);
                } else {
                    $item->product->increment('stock_quantity', $item->quantity);
                }
            }

            // Update order status
            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            DB::commit();

            return $this->sendResponse(
                null,
                'Order cancelled successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendServerError('Error cancelling order: ' . $e->getMessage());
        }
    }

    /**
     * Track order status
     */
    public function track(Business $business, Order $order)
    {
        try {
            if ($order->customer_id !== Auth::id()) {
                return $this->sendForbiddenError('You are not authorized to track this order');
            }

            $tracking = [
                'status' => $order->status,
                'current_location' => $order->current_location,
                'estimated_delivery' => $order->estimated_delivery,
                'tracking_number' => $order->tracking_number,
                'tracking_url' => $order->tracking_url,
                'history' => $order->tracking_history,
            ];

            return $this->sendResponse(
                $tracking,
                'Order tracking information retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving order tracking: ' . $e->getMessage());
        }
    }

    /**
     * Cancel an order
     */
    public function cancel(Business $business, Order $order)
    {
        return $this->destroy($business, $order);
    }
} 