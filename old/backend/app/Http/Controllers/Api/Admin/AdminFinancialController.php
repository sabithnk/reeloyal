<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\FinancialService;
use App\Services\MembershipBillingService;
use App\Services\RevenueAllocationService;
use App\Services\TransactionLedgerService;
use App\Models\Business;
use App\Models\FinancialLedger;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminFinancialController extends Controller
{
    protected $financialService;
    protected $membershipBillingService;
    protected $revenueAllocationService;
    protected $transactionLedgerService;

    public function __construct(
        FinancialService $financialService,
        MembershipBillingService $membershipBillingService,
        RevenueAllocationService $revenueAllocationService,
        TransactionLedgerService $transactionLedgerService
    ) {
        $this->financialService = $financialService;
        $this->membershipBillingService = $membershipBillingService;
        $this->revenueAllocationService = $revenueAllocationService;
        $this->transactionLedgerService = $transactionLedgerService;
    }

    /**
     * Get corporate wallet summary
     */
    public function getCorporateWalletSummary(): JsonResponse
    {
        $result = $this->revenueAllocationService->getCorporateWalletSummary();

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
     * Get corporate wallet history
     */
    public function getCorporateWalletHistory(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'status' => 'nullable|string'
        ]);

        $result = $this->revenueAllocationService->getCorporateWalletHistory($filters);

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
     * Get membership billing overview
     */
    public function getMembershipBilling(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->membershipBillingService->getMembershipStatistics();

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
     * Manually charge membership fee
     */
    public function manualChargeMembership(Request $request, Business $business): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'reason' => 'required|string',
            'payment_details' => 'required|array'
        ]);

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
            'message' => 'Membership fee charged successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Get platform commissions overview
     */
    public function getPlatformCommissions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'business_id' => 'nullable|exists:businesses,id',
            'country_id' => 'nullable|exists:countries,id',
            'subcategory_id' => 'nullable|exists:business_subcategories,id',
            'plan_id' => 'nullable|exists:subscription_plans,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->transactionLedgerService->getLedgerStatistics(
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
     * Get AXA charges overview
     */
    public function getAXACharges(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'business_id' => 'nullable|exists:businesses,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->transactionLedgerService->getLedgerStatistics(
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
     * Get wallet fees overview
     */
    public function getWalletFees(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'fee_type' => 'nullable|string|in:top_up,payout',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $result = $this->transactionLedgerService->getLedgerStatistics(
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
     * Get financial ledger
     */
    public function getLedger(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => 'nullable|string',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'status' => 'nullable|string',
            'entity_type' => 'nullable|string',
            'entity_id' => 'nullable|integer'
        ]);

        $result = $this->transactionLedgerService->getLedgerStatistics($filters);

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
     * Create manual ledger entry
     */
    public function createManualLedgerEntry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string',
            'amount' => 'required|numeric',
            'source_entity_type' => 'required|string',
            'source_entity_id' => 'required|integer',
            'destination_entity_type' => 'required|string',
            'destination_entity_id' => 'required|integer',
            'reason' => 'required|string',
            'metadata' => 'nullable|array'
        ]);

        $result = $this->transactionLedgerService->recordEntry(array_merge($validated, [
            'transaction_id' => 'MANUAL_' . time(),
            'status' => 'completed',
            'metadata' => array_merge($validated['metadata'] ?? [], [
                'manual_entry' => true,
                'reason' => $validated['reason'],
                'created_by' => $request->user()->id
            ])
        ]));

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Manual ledger entry created successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Reverse a ledger entry
     */
    public function reverseLedgerEntry(Request $request, FinancialLedger $entry): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string'
        ]);

        $result = $this->transactionLedgerService->reverseEntry($entry, $validated['reason']);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Ledger entry reversed successfully',
            'data' => $result['data']
        ]);
    }
} 