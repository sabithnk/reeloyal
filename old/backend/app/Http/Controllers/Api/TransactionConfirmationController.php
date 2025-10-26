<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TransactionConfirmationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class TransactionConfirmationController extends Controller
{
    protected $transactionConfirmationService;

    public function __construct(TransactionConfirmationService $transactionConfirmationService)
    {
        $this->transactionConfirmationService = $transactionConfirmationService;
    }

    /**
     * Handle manual transaction confirmation
     */
    public function handleManualConfirmation(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'customer_identifier' => 'required|string',
                'amount' => 'required|numeric|min:0',
                'type' => 'required|in:purchase,redemption'
            ]);

            $transaction = $this->transactionConfirmationService->handleManualConfirmation(
                $data['business_id'],
                $data['customer_identifier'],
                $data['amount'],
                $data['type']
            );

            return response()->json([
                'status' => 'success',
                'data' => $transaction
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle QR scan transaction confirmation
     */
    public function handleQrScanConfirmation(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'qr_data' => 'required|string',
                'amount' => 'required|numeric|min:0',
                'type' => 'required|in:purchase,redemption'
            ]);

            $transaction = $this->transactionConfirmationService->handleQrScanConfirmation(
                $data['qr_data'],
                $data['amount'],
                $data['type']
            );

            return response()->json([
                'status' => 'success',
                'data' => $transaction
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle POS API transaction
     */
    public function handlePosTransaction(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'api_key' => 'required|string',
                'customer_identifier' => 'required|string',
                'amount' => 'required|numeric|min:0',
                'type' => 'required|in:purchase,redemption'
            ]);

            $transaction = $this->transactionConfirmationService->handlePosTransaction(
                $data['business_id'],
                $data['api_key'],
                $data['customer_identifier'],
                $data['amount'],
                $data['type']
            );

            return response()->json([
                'status' => 'success',
                'data' => $transaction
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle POS API loyalty redemption
     */
    public function handlePosLoyaltyRedemption(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'api_key' => 'required|string',
                'customer_identifier' => 'required|string',
                'points' => 'required|integer|min:1'
            ]);

            $transaction = $this->transactionConfirmationService->handlePosLoyaltyRedemption(
                $data['business_id'],
                $data['api_key'],
                $data['customer_identifier'],
                $data['points']
            );

            return response()->json([
                'status' => 'success',
                'data' => $transaction
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get customer loyalty balance via POS API
     */
    public function getCustomerLoyaltyBalance(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'business_id' => 'required|exists:businesses,id',
                'api_key' => 'required|string',
                'customer_identifier' => 'required|string'
            ]);

            $balance = $this->transactionConfirmationService->getCustomerLoyaltyBalance(
                $data['business_id'],
                $data['api_key'],
                $data['customer_identifier']
            );

            return response()->json([
                'status' => 'success',
                'data' => [
                    'balance' => $balance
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