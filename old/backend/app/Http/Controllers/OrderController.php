<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $orders = Order::with(['user', 'store', 'items.product'])
            ->where('user_id', auth()->id())
            ->paginate(10);
        return response()->json($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|string',
            'billing_address' => 'required|string',
            'shipping_method' => 'required|string',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        $order = Order::create([
            'user_id' => auth()->id(),
            'store_id' => $validated['store_id'],
            'order_number' => 'ORD-' . strtoupper(Str::random(10)),
            'status' => 'pending',
            'payment_status' => 'pending',
            'shipping_address' => $validated['shipping_address'],
            'billing_address' => $validated['billing_address'],
            'shipping_method' => $validated['shipping_method'],
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $total = 0;
        foreach ($validated['items'] as $item) {
            $product = Product::findOrFail($item['product_id']);
            $price = $product->sale_price ?? $product->price;
            $itemTotal = $price * $item['quantity'];
            $total += $itemTotal;

            $order->items()->create([
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'price' => $price,
                'total' => $itemTotal,
            ]);
        }

        $order->update(['total_amount' => $total]);

        return response()->json($order->load(['items.product']), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);
        return response()->json($order->load(['user', 'store', 'items.product']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'status' => 'sometimes|required|string|in:pending,processing,shipped,delivered,cancelled',
            'payment_status' => 'sometimes|required|string|in:pending,paid,failed,refunded',
            'shipping_address' => 'sometimes|required|string',
            'billing_address' => 'sometimes|required|string',
            'notes' => 'nullable|string',
        ]);

        $order->update($validated);

        return response()->json($order->load(['items.product']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order): JsonResponse
    {
        $this->authorize('delete', $order);
        
        $order->delete();
        
        return response()->json(null, 204);
    }

    public function storeOrders(Store $store): JsonResponse
    {
        $this->authorize('viewStoreOrders', $store);
        
        $orders = $store->orders()
            ->with(['user', 'items.product'])
            ->paginate(10);
            
        return response()->json($orders);
    }
}
