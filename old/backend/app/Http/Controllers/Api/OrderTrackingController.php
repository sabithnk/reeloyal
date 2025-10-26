<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderTrackingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class OrderTrackingController extends Controller
{
    protected $orderTrackingService;

    public function __construct(OrderTrackingService $orderTrackingService)
    {
        $this->orderTrackingService = $orderTrackingService;
    }

    /**
     * Get order tracking details
     */
    public function getOrderTracking($orderId): JsonResponse
    {
        try {
            $tracking = $this->orderTrackingService->getOrderTracking($orderId);

            return response()->json([
                'status' => 'success',
                'data' => $tracking
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'status' => 'required|string',
                'notes' => 'nullable|string'
            ]);

            $order = $this->orderTrackingService->updateOrderStatus(
                $orderId,
                $data['status'],
                $data['notes'] ?? null
            );

            return response()->json([
                'status' => 'success',
                'data' => $order
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Assign delivery partner
     */
    public function assignDeliveryPartner(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'delivery_partner_id' => 'required|exists:delivery_partners,id'
            ]);

            $order = $this->orderTrackingService->assignDeliveryPartner(
                $orderId,
                $data['delivery_partner_id']
            );

            return response()->json([
                'status' => 'success',
                'data' => $order
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update delivery location
     */
    public function updateDeliveryLocation(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'latitude' => 'required|numeric',
                'longitude' => 'required|numeric'
            ]);

            $order = $this->orderTrackingService->updateDeliveryLocation(
                $orderId,
                $data['latitude'],
                $data['longitude']
            );

            return response()->json([
                'status' => 'success',
                'data' => $order
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate ETA
     */
    public function calculateETA(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'current_latitude' => 'required|numeric',
                'current_longitude' => 'required|numeric'
            ]);

            $eta = $this->orderTrackingService->calculateETA(
                $data['current_latitude'],
                $data['current_longitude'],
                $orderId
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'eta' => $eta
                ]
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
} 