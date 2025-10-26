<?php

namespace App\Http\Controllers\Api;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TransactionController extends BaseController
{
    /**
     * Display a listing of transactions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Transaction::query();

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('wallet_id')) {
            $query->where('wallet_id', $request->wallet_id);
        }

        if ($request->has('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }

        if ($request->has('reference_id')) {
            $query->where('reference_id', $request->reference_id);
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $transactions = $query->paginate($perPage);

        return $this->sendResponse($transactions, 'Transactions retrieved successfully');
    }

    /**
     * Display the specified transaction.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $transaction = Transaction::with(['wallet.user', 'wallet.business'])
            ->findOrFail($id);

        return $this->sendResponse($transaction, 'Transaction retrieved successfully');
    }

    /**
     * Reverse the specified transaction.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function reverse($id)
    {
        $transaction = Transaction::findOrFail($id);

        try {
            DB::beginTransaction();

            // Check if transaction can be reversed
            if ($transaction->status !== 'completed') {
                return $this->sendError('Only completed transactions can be reversed');
            }

            // Create reversal transaction
            $reversal = $transaction->wallet->transactions()->create([
                'uuid' => Str::uuid(),
                'type' => $transaction->type === 'credit' ? 'debit' : 'credit',
                'amount' => $transaction->amount,
                'description' => 'Reversal of transaction ' . $transaction->uuid,
                'reference_type' => 'reversal',
                'reference_id' => $transaction->id,
                'status' => 'completed',
            ]);

            // Mark original transaction as reversed
            $transaction->reverse();

            DB::commit();

            return $this->sendResponse($reversal, 'Transaction reversed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error reversing transaction: ' . $e->getMessage());
        }
    }

    /**
     * Get transaction statistics.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics(Request $request)
    {
        $query = Transaction::query();

        // Apply date range filter
        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        // Calculate statistics
        $statistics = [
            'total_transactions' => $query->count(),
            'total_credits' => $query->where('type', 'credit')->sum('amount'),
            'total_debits' => $query->where('type', 'debit')->sum('amount'),
            'net_amount' => $query->where('type', 'credit')->sum('amount') - 
                          $query->where('type', 'debit')->sum('amount'),
            'average_transaction' => $query->avg('amount'),
            'status_breakdown' => $query->select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get(),
            'type_breakdown' => $query->select('type', DB::raw('count(*) as count'))
                ->groupBy('type')
                ->get(),
        ];

        return $this->sendResponse($statistics, 'Transaction statistics retrieved successfully');
    }

    /**
     * Export transactions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function export(Request $request)
    {
        $query = Transaction::query();

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('wallet_id')) {
            $query->where('wallet_id', $request->wallet_id);
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        // Get transactions
        $transactions = $query->with(['wallet.user', 'wallet.business'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Format data for export
        $exportData = $transactions->map(function ($transaction) {
            return [
                'UUID' => $transaction->uuid,
                'Type' => $transaction->type,
                'Amount' => $transaction->amount,
                'Description' => $transaction->description,
                'Status' => $transaction->status,
                'Wallet' => $transaction->wallet->uuid,
                'User' => $transaction->wallet->user ? $transaction->wallet->user->email : null,
                'Business' => $transaction->wallet->business ? $transaction->wallet->business->name : null,
                'Created At' => $transaction->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return $this->sendResponse($exportData, 'Transactions exported successfully');
    }
} 