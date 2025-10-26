<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinancialService;
use App\Services\MembershipBillingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FinancialController extends Controller
{
    protected $financialService;
    protected $membershipBillingService;

    public function __construct(
        FinancialService $financialService,
        MembershipBillingService $membershipBillingService
    ) {
        $this->financialService = $financialService;
        $this->membershipBillingService = $membershipBillingService;
    }

    /**
     * Get business's subscription plan details
     */
    public function getMyPlan(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'plan' => $business->subscriptionPlan,
                'status' => $business->subscription_status,
                'expires_at' => $business->subscription_expires_at,
                'renewal_date' => $business->subscription_expires_at->subDays(30),
                'is_auto_renewal' => $business->is_auto_renewal
            ]
        ]);
    }

    /**
     * Initiate subscription renewal
     */
    public function renewSubscription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => 'required|string',
            'payment_details' => 'required|array'
        ]);

        $business = $request->user()->business;
        $result = $this->financialService->processMembershipPayment(
            $business,
            $validated
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription renewed successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's invoices
     */
    public function getInvoices(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $result = $this->membershipBillingService->getTransactionHistory(
            $business,
            ['type' => 'membership_fee']
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's financial transactions
     */
    public function getTransactions(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $filters = $request->validate([
            'type' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'status' => 'nullable|string'
        ]);

        $result = $this->financialService->getTransactionHistory($business, $filters);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's financial summary
     */
    public function getFinancialSummary(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $result = $this->financialService->getFinancialSummary($business);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's commission history
     */
    public function getCommissionHistory(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $filters = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->financialService->getTransactionHistory(
            $business,
            array_merge($filters, ['type' => 'platform_commission'])
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's AXA charges
     */
    public function getAXACharges(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $filters = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->financialService->getTransactionHistory(
            $business,
            array_merge($filters, ['type' => 'axa_charge'])
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Get business's wallet fees
     */
    public function getWalletFees(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $filters = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'fee_type' => 'nullable|string|in:top_up,payout'
        ]);

        $result = $this->financialService->getTransactionHistory(
            $business,
            array_merge($filters, [
                'type' => $filters['fee_type'] ? $filters['fee_type'] . '_fee' : null
            ])
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }

    /**
     * Download invoice
     */
    public function downloadInvoice(Request $request, string $transactionId): JsonResponse
    {
        $business = $request->user()->business;
        $result = $this->membershipBillingService->generateInvoice($business, $transactionId);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'download_url' => $result['data']['download_url']
            ]
        ]);
    }
} 