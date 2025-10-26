<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderDisputeService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class OrderDisputeController extends Controller
{
    protected $orderDisputeService;

    public function __construct(OrderDisputeService $orderDisputeService)
    {
        $this->orderDisputeService = $orderDisputeService;
    }

    /**
     * Create a new dispute
     */
    public function createDispute(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'order_id' => 'required|exists:orders,id',
                'reason' => 'required|string',
                'description' => 'required|string',
                'evidence' => 'nullable|array',
                'evidence.*' => 'file|mimes:jpeg,png,jpg,pdf|max:5120'
            ]);

            $dispute = $this->orderDisputeService->createDispute(
                $data['order_id'],
                $data['reason'],
                $data['description'],
                $data['evidence'] ?? []
            );

            return response()->json([
                'status' => 'success',
                'data' => $dispute
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process a refund
     */
    public function processRefund(Request $request, $disputeId): JsonResponse
    {
        try {
            $data = $request->validate([
                'amount' => 'required|numeric|min:0',
                'reason' => 'required|string',
                'payment_refund_id' => 'nullable|string'
            ]);

            $refund = $this->orderDisputeService->processRefund(
                $disputeId,
                $data['amount'],
                $data['reason'],
                $data['payment_refund_id'] ?? null
            );

            return response()->json([
                'status' => 'success',
                'data' => $refund
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve a dispute
     */
    public function resolveDispute(Request $request, $disputeId): JsonResponse
    {
        try {
            $data = $request->validate([
                'resolution' => 'required|string',
                'notes' => 'nullable|string'
            ]);

            $dispute = $this->orderDisputeService->resolveDispute(
                $disputeId,
                $data['resolution'],
                $data['notes'] ?? null
            );

            return response()->json([
                'status' => 'success',
                'data' => $dispute
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dispute details
     */
    public function getDispute($disputeId): JsonResponse
    {
        try {
            $dispute = $this->orderDisputeService->getDispute($disputeId);

            return response()->json([
                'status' => 'success',
                'data' => $dispute
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get order disputes
     */
    public function getOrderDisputes($orderId): JsonResponse
    {
        try {
            $disputes = $this->orderDisputeService->getOrderDisputes($orderId);

            return response()->json([
                'status' => 'success',
                'data' => $disputes
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user disputes
     */
    public function getUserDisputes(): JsonResponse
    {
        try {
            $disputes = $this->orderDisputeService->getUserDisputes(auth()->id());

            return response()->json([
                'status' => 'success',
                'data' => $disputes
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get business disputes
     */
    public function getBusinessDisputes($businessId): JsonResponse
    {
        try {
            $disputes = $this->orderDisputeService->getBusinessDisputes($businessId);

            return response()->json([
                'status' => 'success',
                'data' => $disputes
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
} 