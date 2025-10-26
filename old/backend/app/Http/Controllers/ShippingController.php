<?php

namespace App\Http\Controllers;

use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\ShippingRate;
use App\Models\ShippingTracking;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ShippingController extends Controller
{
    /**
     * Get all shipping methods.
     */
    public function methods(Request $request): JsonResponse
    {
        $methods = ShippingMethod::active()
            ->ordered()
            ->with(['rates' => function ($query) {
                $query->active();
            }])
            ->get();

        return response()->json($methods);
    }

    /**
     * Get all shipping zones.
     */
    public function zones(Request $request): JsonResponse
    {
        $zones = ShippingZone::active()
            ->with(['rates' => function ($query) {
                $query->active();
            }])
            ->get();

        return response()->json($zones);
    }

    /**
     * Calculate shipping rates for an order.
     */
    public function calculateRates(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $order = Order::with('items')->findOrFail($request->order_id);
        $rates = [];

        // Get all active shipping methods
        $methods = ShippingMethod::active()->ordered()->get();

        foreach ($methods as $method) {
            $cost = $method->calculateCost($order);
            if ($cost !== null) {
                $rates[] = [
                    'method' => $method,
                    'cost' => $cost,
                ];
            }
        }

        return response()->json($rates);
    }

    /**
     * Get tracking information for an order.
     */
    public function tracking(Request $request, Order $order): JsonResponse
    {
        $tracking = $order->tracking;
        if (!$tracking) {
            return response()->json(['message' => 'No tracking information available'], 404);
        }

        // Update tracking information from carrier
        $tracking->updateFromCarrier();

        return response()->json($tracking);
    }

    /**
     * Create a new shipping method.
     */
    public function createMethod(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:shipping_methods',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $method = ShippingMethod::create($request->all());

        return response()->json($method, 201);
    }

    /**
     * Create a new shipping zone.
     */
    public function createZone(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'countries' => 'nullable|array',
            'states' => 'nullable|array',
            'cities' => 'nullable|array',
            'postal_codes' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $zone = ShippingZone::create($request->all());

        return response()->json($zone, 201);
    }

    /**
     * Create a new shipping rate.
     */
    public function createRate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'shipping_method_id' => 'required|exists:shipping_methods,id',
            'shipping_zone_id' => 'required|exists:shipping_zones,id',
            'base_rate' => 'required|numeric|min:0',
            'per_item_rate' => 'numeric|min:0',
            'per_weight_rate' => 'numeric|min:0',
            'min_order_amount' => 'numeric|min:0',
            'max_order_amount' => 'numeric|min:0',
            'min_weight' => 'integer|min:0',
            'max_weight' => 'integer|min:0',
            'estimated_days' => 'integer|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $rate = ShippingRate::create($request->all());

        return response()->json($rate, 201);
    }

    /**
     * Update a shipping method.
     */
    public function updateMethod(Request $request, ShippingMethod $method): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'string|max:255',
            'code' => 'string|max:50|unique:shipping_methods,code,' . $method->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $method->update($request->all());

        return response()->json($method);
    }

    /**
     * Update a shipping zone.
     */
    public function updateZone(Request $request, ShippingZone $zone): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'string|max:255',
            'description' => 'nullable|string',
            'countries' => 'nullable|array',
            'states' => 'nullable|array',
            'cities' => 'nullable|array',
            'postal_codes' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $zone->update($request->all());

        return response()->json($zone);
    }

    /**
     * Update a shipping rate.
     */
    public function updateRate(Request $request, ShippingRate $rate): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'shipping_method_id' => 'exists:shipping_methods,id',
            'shipping_zone_id' => 'exists:shipping_zones,id',
            'base_rate' => 'numeric|min:0',
            'per_item_rate' => 'numeric|min:0',
            'per_weight_rate' => 'numeric|min:0',
            'min_order_amount' => 'numeric|min:0',
            'max_order_amount' => 'numeric|min:0',
            'min_weight' => 'integer|min:0',
            'max_weight' => 'integer|min:0',
            'estimated_days' => 'integer|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $rate->update($request->all());

        return response()->json($rate);
    }

    /**
     * Delete a shipping method.
     */
    public function deleteMethod(ShippingMethod $method): JsonResponse
    {
        $method->delete();
        return response()->json(null, 204);
    }

    /**
     * Delete a shipping zone.
     */
    public function deleteZone(ShippingZone $zone): JsonResponse
    {
        $zone->delete();
        return response()->json(null, 204);
    }

    /**
     * Delete a shipping rate.
     */
    public function deleteRate(ShippingRate $rate): JsonResponse
    {
        $rate->delete();
        return response()->json(null, 204);
    }
} 