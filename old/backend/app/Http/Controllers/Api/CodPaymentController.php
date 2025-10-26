<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MarketplaceService;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CodPaymentController extends Controller
{
    protected $marketplaceService;

    public function __construct(MarketplaceService $marketplaceService)
    {
        $this->marketplaceService = $marketplaceService;
    }

    /**
     * Verify COD OTP for an order
     */
    public function verifyOtp(Request $request, $orderId)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $order = $this->marketplaceService->verifyCodOtp($orderId, $request->otp);
            
            return response()->json([
                'status' => 'success',
                'message' => 'OTP verified successfully',
                'data' => [
                    'order_id' => $order->id,
                    'verification_status' => 'verified',
                    'verified_at' => $order->payment_details['verified_at'] ?? null
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Resend COD verification OTP
     */
    public function resendOtp(Request $request, $orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
            
            if ($order->payment_method !== 'cod') {
                throw new \Exception('This order is not a COD order.');
            }

            $this->marketplaceService->handleCodVerification($order, $order->paymentMethod);
            
            return response()->json([
                'status' => 'success',
                'message' => 'OTP resent successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update COD payment status
     */
    public function updatePaymentStatus(Request $request, $orderId)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:received,pending,failed',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $order = Order::findOrFail($orderId);
            
            if ($order->payment_method !== 'cod') {
                throw new \Exception('This order is not a COD order.');
            }

            $order->update([
                'payment_status' => $request->status,
                'payment_details' => array_merge($order->payment_details ?? [], [
                    'status' => $request->status,
                    'notes' => $request->notes,
                    'updated_at' => now()
                ])
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Payment status updated successfully',
                'data' => [
                    'order_id' => $order->id,
                    'payment_status' => $order->payment_status,
                    'updated_at' => $order->payment_details['updated_at']
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
} 