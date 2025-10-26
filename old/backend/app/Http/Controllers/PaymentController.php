<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Models\PaymentRefund;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Get all payment methods.
     */
    public function methods(Request $request): JsonResponse
    {
        $methods = PaymentMethod::active()
            ->ordered()
            ->get();

        return response()->json($methods);
    }

    /**
     * Get payment method details.
     */
    public function method(PaymentMethod $method): JsonResponse
    {
        return response()->json($method);
    }

    /**
     * Process a payment.
     */
    public function process(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'payment_details' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $order = Order::findOrFail($request->order_id);
        $method = PaymentMethod::findOrFail($request->payment_method_id);

        // Check if amount is valid for the payment method
        if (!$method->isAmountValid($order->total)) {
            return response()->json([
                'message' => 'Order amount is not within the payment method limits'
            ], 422);
        }

        // Create transaction
        $transaction = PaymentTransaction::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'transaction_id' => Str::uuid(),
            'status' => 'pending',
            'amount' => $order->total,
            'currency' => 'USD',
            'payment_details' => $request->payment_details,
        ]);

        // Process payment through gateway
        try {
            // This would be implemented based on the specific payment gateway
            // For example, using Stripe, PayPal, or other payment processors
            $response = $this->processPayment($transaction, $method);

            if ($response['success']) {
                $transaction->markAsPaid();
                $transaction->gateway_response = $response;
                $transaction->save();

                return response()->json([
                    'message' => 'Payment processed successfully',
                    'transaction' => $transaction
                ]);
            } else {
                $transaction->markAsFailed();
                $transaction->gateway_response = $response;
                $transaction->save();

                return response()->json([
                    'message' => 'Payment processing failed',
                    'error' => $response['error']
                ], 422);
            }
        } catch (\Exception $e) {
            $transaction->markAsFailed();
            $transaction->gateway_response = ['error' => $e->getMessage()];
            $transaction->save();

            return response()->json([
                'message' => 'Payment processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get transaction details.
     */
    public function transaction(PaymentTransaction $transaction): JsonResponse
    {
        return response()->json($transaction->load(['order', 'paymentMethod', 'refunds']));
    }

    /**
     * Process a refund.
     */
    public function refund(Request $request, PaymentTransaction $transaction): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01|max:' . $transaction->amount,
            'reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!$transaction->isRefundable()) {
            return response()->json([
                'message' => 'Transaction is not refundable'
            ], 422);
        }

        // Create refund
        $refund = PaymentRefund::create([
            'transaction_id' => $transaction->id,
            'refund_id' => Str::uuid(),
            'amount' => $request->amount,
            'reason' => $request->reason,
            'refunded_at' => now(),
        ]);

        // Process refund through gateway
        try {
            // This would be implemented based on the specific payment gateway
            $response = $this->processRefund($refund, $transaction->paymentMethod);

            if ($response['success']) {
                $refund->gateway_response = $response;
                $refund->save();

                // Update transaction if fully refunded
                if ($transaction->isFullyRefunded()) {
                    $transaction->refunded_at = now();
                    $transaction->save();
                }

                return response()->json([
                    'message' => 'Refund processed successfully',
                    'refund' => $refund
                ]);
            } else {
                $refund->delete();

                return response()->json([
                    'message' => 'Refund processing failed',
                    'error' => $response['error']
                ], 422);
            }
        } catch (\Exception $e) {
            $refund->delete();

            return response()->json([
                'message' => 'Refund processing failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new payment method.
     */
    public function createMethod(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:payment_methods',
            'description' => 'nullable|string',
            'gateway' => 'required|string|max:50',
            'gateway_config' => 'nullable|array',
            'processing_fee' => 'numeric|min:0',
            'min_amount' => 'numeric|min:0',
            'max_amount' => 'numeric|min:0',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $method = PaymentMethod::create($request->all());

        return response()->json($method, 201);
    }

    /**
     * Update a payment method.
     */
    public function updateMethod(Request $request, PaymentMethod $method): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'string|max:255',
            'code' => 'string|max:50|unique:payment_methods,code,' . $method->id,
            'description' => 'nullable|string',
            'gateway' => 'string|max:50',
            'gateway_config' => 'nullable|array',
            'processing_fee' => 'numeric|min:0',
            'min_amount' => 'numeric|min:0',
            'max_amount' => 'numeric|min:0',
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
     * Delete a payment method.
     */
    public function deleteMethod(PaymentMethod $method): JsonResponse
    {
        $method->delete();
        return response()->json(null, 204);
    }

    /**
     * Process payment through gateway.
     */
    protected function processPayment($transaction, $method)
    {
        // This would be implemented based on the specific payment gateway
        // For example, using Stripe, PayPal, or other payment processors
        return [
            'success' => true,
            'transaction_id' => $transaction->transaction_id,
            'status' => 'completed',
        ];
    }

    /**
     * Process refund through gateway.
     */
    protected function processRefund($refund, $method)
    {
        // This would be implemented based on the specific payment gateway
        // For example, using Stripe, PayPal, or other payment processors
        return [
            'success' => true,
            'refund_id' => $refund->refund_id,
            'status' => 'completed',
        ];
    }
} 