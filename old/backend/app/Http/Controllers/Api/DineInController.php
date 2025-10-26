<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DineInService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class DineInController extends Controller
{
    protected $dineInService;

    public function __construct(DineInService $dineInService)
    {
        $this->dineInService = $dineInService;
    }

    /**
     * Generate table QR code
     */
    public function generateTableQR(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'table_id' => 'required|exists:tables,id'
            ]);

            $qrCode = $this->dineInService->generateTableQR(
                $data['business_id'],
                $data['table_id']
            );

            return response()->json([
                'status' => 'success',
                'data' => $qrCode
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle QR scan
     */
    public function handleQRScan(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'qr_data' => 'required|string',
                'latitude' => 'required|numeric',
                'longitude' => 'required|numeric'
            ]);

            $result = $this->dineInService->handleQRScan(
                $data['qr_data'],
                $data['latitude'],
                $data['longitude']
            );

            return response()->json([
                'status' => 'success',
                'data' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Place dine-in order
     */
    public function placeDineInOrder(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'table_id' => 'required|exists:tables,id',
                'items' => 'required|array',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.notes' => 'nullable|string'
            ]);

            $order = $this->dineInService->placeDineInOrder($data);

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
     * Handle bill split
     */
    public function handleBillSplit(Request $request, $orderId): JsonResponse
    {
        try {
            $data = $request->validate([
                'split_type' => 'required|in:items,percentage,amount',
                'splits' => 'required|array',
                'splits.*.user_id' => 'required|exists:users,id',
                'splits.*.value' => 'required|numeric'
            ]);

            $result = $this->dineInService->handleBillSplit($orderId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $result
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Occupy table
     */
    public function occupyTable(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'table_id' => 'required|exists:tables,id'
            ]);

            $table = $this->dineInService->occupyTable($data['table_id']);

            return response()->json([
                'status' => 'success',
                'data' => $table
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Vacate table
     */
    public function vacateTable(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'table_id' => 'required|exists:tables,id'
            ]);

            $table = $this->dineInService->vacateTable($data['table_id']);

            return response()->json([
                'status' => 'success',
                'data' => $table
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check table availability
     */
    public function checkTableAvailability(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'table_id' => 'required|exists:tables,id'
            ]);

            $isAvailable = $this->dineInService->isTableAvailable($data['table_id']);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'is_available' => $isAvailable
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