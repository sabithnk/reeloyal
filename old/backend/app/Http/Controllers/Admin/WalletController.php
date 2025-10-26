<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\PayoutRequest;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WalletController extends Controller
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * List all wallets
     */
    public function index(Request $request)
    {
        try {
            $query = Wallet::with(['user', 'business']);

            // Apply filters
            if ($request->has('type')) {
                $query->ofType($request->type);
            }

            if ($request->has('business_id')) {
                $query->ofBusiness($request->business_id);
            }

            if ($request->has('is_active')) {
                $query->where('is_active', $request->is_active);
            }

            $wallets = $query->latest()->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'wallets' => $wallets
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wallets',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get wallet details
     */
    public function show(Wallet $wallet)
    {
        try {
            $wallet->load(['user', 'business', 'transactions' => function ($query) {
                $query->latest()->limit(10);
            }]);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'wallet' => $wallet
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wallet details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get wallet transactions
     */
    public function transactions(Request $request, Wallet $wallet)
    {
        try {
            $filters = $request->only([
                'type',
                'status',
                'start_date',
                'end_date',
                'per_page'
            ]);

            $transactions = $this->walletService->getTransactionHistory($wallet, $filters);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'transactions' => $transactions
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch transactions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Adjust wallet balance
     */
    public function adjustBalance(Request $request, Wallet $wallet)
    {
        try {
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric',
                'type' => 'required|in:credit,debit',
                'description' => 'required|string|max:500',
                'metadata' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            if ($request->type === 'credit') {
                $transaction = $this->walletService->credit(
                    $wallet,
                    $request->amount,
                    'admin_adjustment',
                    0,
                    $request->description,
                    $request->metadata,
                    $request->user()
                );
            } else {
                $transaction = $this->walletService->debit(
                    $wallet,
                    $request->amount,
                    'admin_adjustment',
                    0,
                    $request->description,
                    $request->metadata,
                    $request->user()
                );
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet balance adjusted successfully',
                'data' => [
                    'transaction' => $transaction
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to adjust wallet balance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * List payout requests
     */
    public function payoutRequests(Request $request)
    {
        try {
            $query = PayoutRequest::with(['user', 'wallet']);

            // Apply filters
            if ($request->has('status')) {
                $query->ofStatus($request->status);
            }

            if ($request->has('payment_method')) {
                $query->ofPaymentMethod($request->payment_method);
            }

            if ($request->has('start_date')) {
                $query->where('created_at', '>=', $request->start_date);
            }

            if ($request->has('end_date')) {
                $query->where('created_at', '<=', $request->end_date);
            }

            $payouts = $query->latest()->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'payouts' => $payouts
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch payout requests',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payout request
     */
    public function processPayout(Request $request, PayoutRequest $payoutRequest)
    {
        try {
            $validator = Validator::make($request->all(), [
                'action' => 'required|in:approve,reject,process,fail',
                'reason' => 'required_if:action,reject,fail|string|max:500',
                'notes' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            switch ($request->action) {
                case 'approve':
                    $payoutRequest->approve($request->user(), $request->notes);
                    break;
                case 'reject':
                    $payoutRequest->reject($request->user(), $request->reason, $request->notes);
                    break;
                case 'process':
                    $payoutRequest->process($request->user(), $request->notes);
                    break;
                case 'fail':
                    $payoutRequest->fail($request->user(), $request->reason, $request->notes);
                    break;
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Payout request processed successfully',
                'data' => [
                    'payout_request' => $payoutRequest
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process payout request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get wallet statistics
     */
    public function statistics()
    {
        try {
            $stats = [
                'total_wallets' => Wallet::count(),
                'active_wallets' => Wallet::where('is_active', true)->count(),
                'total_balance' => Wallet::sum('balance'),
                'pending_payouts' => PayoutRequest::where('status', PayoutRequest::STATUS_PENDING)->count(),
                'total_payouts' => PayoutRequest::where('status', PayoutRequest::STATUS_PROCESSED)->sum('amount'),
                'recent_transactions' => WalletTransaction::with(['wallet.user'])
                    ->latest()
                    ->limit(10)
                    ->get()
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'statistics' => $stats
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wallet statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 