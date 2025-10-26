<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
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
     * Get user's wallets
     */
    public function index(Request $request)
    {
        try {
            $wallets = $request->user()->wallets()
                ->with(['business'])
                ->get();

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
    public function show(Request $request, Wallet $wallet)
    {
        try {
            // Check if user owns the wallet
            if ($wallet->user_id !== $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $wallet->load(['business']);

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
            // Check if user owns the wallet
            if ($wallet->user_id !== $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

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
     * Create payout request
     */
    public function createPayout(Request $request, Wallet $wallet)
    {
        try {
            // Check if user owns the wallet
            if ($wallet->user_id !== $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:0',
                'payment_method' => 'required|in:' . implode(',', PayoutRequest::getPaymentMethods()),
                'payment_details' => 'required|array',
                'notes' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $payoutRequest = $this->walletService->createPayoutRequest(
                $wallet,
                $request->amount,
                $request->payment_method,
                $request->payment_details,
                $request->notes
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Payout request created successfully',
                'data' => [
                    'payout_request' => $payoutRequest
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create payout request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payout history
     */
    public function payoutHistory(Request $request, Wallet $wallet)
    {
        try {
            // Check if user owns the wallet
            if ($wallet->user_id !== $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $filters = $request->only([
                'status',
                'payment_method',
                'start_date',
                'end_date',
                'per_page'
            ]);

            $payouts = $this->walletService->getPayoutHistory($wallet, $filters);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'payouts' => $payouts
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch payout history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get wallet balance
     */
    public function balance(Request $request, Wallet $wallet)
    {
        try {
            // Check if user owns the wallet
            if ($wallet->user_id !== $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $balance = $this->walletService->getBalance($wallet);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'balance' => $balance,
                    'currency' => $wallet->currency
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wallet balance',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 