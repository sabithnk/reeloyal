<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletOperationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class WalletTransactionController extends Controller
{
    protected $walletOperationService;

    public function __construct(WalletOperationService $walletOperationService)
    {
        $this->walletOperationService = $walletOperationService;
    }

    public function index(Request $request, Wallet $wallet)
    {
        $request->validate([
            'type' => ['nullable', Rule::in(['credit', 'debit', 'transfer_in', 'transfer_out', 'adjustment'])],
            'status' => ['nullable', Rule::in(['pending', 'completed', 'failed', 'reversed'])],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100'
        ]);

        $query = $wallet->transactions()
            ->when($request->type, fn($q) => $q->ofType($request->type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->start_date, fn($q) => $q->whereDate('created_at', '>=', $request->start_date))
            ->when($request->end_date, fn($q) => $q->whereDate('created_at', '<=', $request->end_date))
            ->latest();

        return response()->json([
            'transactions' => $query->paginate($request->per_page ?? 15),
            'summary' => [
                'total_credits' => $query->clone()->credits()->sum('amount'),
                'total_debits' => $query->clone()->debits()->sum('amount'),
                'current_balance' => $wallet->balance
            ]
        ]);
    }

    public function credit(Request $request, Wallet $wallet)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'metadata' => 'nullable|array'
        ]);

        try {
            DB::beginTransaction();

            $transaction = $this->walletOperationService->credit(
                $wallet,
                $request->amount,
                $request->description,
                $request->reference_type,
                $request->reference_id,
                $request->metadata
            );

            DB::commit();

            return response()->json([
                'message' => 'Amount credited successfully',
                'transaction' => $transaction
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Wallet credit failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to credit amount',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function debit(Request $request, Wallet $wallet)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'metadata' => 'nullable|array'
        ]);

        try {
            DB::beginTransaction();

            $transaction = $this->walletOperationService->debit(
                $wallet,
                $request->amount,
                $request->description,
                $request->reference_type,
                $request->reference_id,
                $request->metadata
            );

            DB::commit();

            return response()->json([
                'message' => 'Amount debited successfully',
                'transaction' => $transaction
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Wallet debit failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to debit amount',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function transfer(Request $request, Wallet $wallet)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'destination_wallet_id' => 'required|exists:wallets,id',
            'description' => 'required|string|max:255',
            'metadata' => 'nullable|array'
        ]);

        try {
            DB::beginTransaction();

            $destinationWallet = Wallet::findOrFail($request->destination_wallet_id);
            
            $transactions = $this->walletOperationService->transfer(
                $wallet,
                $destinationWallet,
                $request->amount,
                $request->description,
                $request->metadata
            );

            DB::commit();

            return response()->json([
                'message' => 'Transfer completed successfully',
                'source_transaction' => $transactions['source'],
                'destination_transaction' => $transactions['destination']
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Wallet transfer failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to transfer amount',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reverse(WalletTransaction $transaction)
    {
        if (!$transaction->isReversible()) {
            return response()->json([
                'message' => 'Transaction cannot be reversed'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $reversal = $this->walletOperationService->reverseTransaction($transaction);

            DB::commit();

            return response()->json([
                'message' => 'Transaction reversed successfully',
                'reversal_transaction' => $reversal
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Transaction reversal failed: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Failed to reverse transaction',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(WalletTransaction $transaction)
    {
        return response()->json([
            'transaction' => $transaction->load(['wallet', 'relatedWallet', 'creator', 'reference'])
        ]);
    }
} 