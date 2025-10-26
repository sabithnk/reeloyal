<?php

namespace App\Services;

use App\Models\FinancialLedger;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RevenueAllocationService
{
    protected $transactionLedgerService;
    protected $walletOperationService;

    public function __construct(
        TransactionLedgerService $transactionLedgerService,
        WalletOperationService $walletOperationService
    ) {
        $this->transactionLedgerService = $transactionLedgerService;
        $this->walletOperationService = $walletOperationService;
    }

    /**
     * Allocate revenue to the corporate wallet
     */
    public function allocateToCorporateWallet(
        float $amount,
        string $type,
        $sourceEntity,
        string $transactionId
    ): array {
        try {
            DB::beginTransaction();

            // Get corporate wallet
            $corporateWallet = Wallet::where('type', 'corporate')->first();

            if (!$corporateWallet) {
                throw new \Exception('Corporate wallet not found');
            }

            // Credit corporate wallet
            $creditResult = $this->walletOperationService->creditWallet(
                $corporateWallet,
                $amount,
                $type
            );

            if (!$creditResult['success']) {
                throw new \Exception($creditResult['message']);
            }

            // Record in financial ledger
            $ledgerEntry = $this->transactionLedgerService->recordEntry([
                'transaction_id' => $transactionId,
                'type' => $type,
                'amount' => $amount,
                'source_entity_type' => get_class($sourceEntity),
                'source_entity_id' => $sourceEntity->id,
                'destination_entity_type' => 'wallet',
                'destination_entity_id' => $corporateWallet->id,
                'status' => 'completed',
                'metadata' => [
                    'wallet_balance' => $corporateWallet->balance,
                    'transaction_type' => $type
                ]
            ]);

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'amount' => $amount,
                    'type' => $type,
                    'wallet_balance' => $corporateWallet->balance,
                    'ledger_entry' => $ledgerEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to allocate revenue to corporate wallet: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to allocate revenue to corporate wallet: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get corporate wallet summary
     */
    public function getCorporateWalletSummary(): array
    {
        try {
            $corporateWallet = Wallet::where('type', 'corporate')->first();

            if (!$corporateWallet) {
                throw new \Exception('Corporate wallet not found');
            }

            // Get recent transactions
            $recentTransactions = FinancialLedger::where('destination_entity_type', 'wallet')
                ->where('destination_entity_id', $corporateWallet->id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            // Get revenue by type
            $revenueByType = FinancialLedger::where('destination_entity_type', 'wallet')
                ->where('destination_entity_id', $corporateWallet->id)
                ->where('status', 'completed')
                ->select('type', DB::raw('SUM(amount) as total'))
                ->groupBy('type')
                ->get();

            return [
                'success' => true,
                'data' => [
                    'wallet' => $corporateWallet,
                    'recent_transactions' => $recentTransactions,
                    'revenue_by_type' => $revenueByType
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get corporate wallet summary: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get corporate wallet summary: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get corporate wallet transaction history
     */
    public function getCorporateWalletHistory(array $filters = []): array
    {
        try {
            $corporateWallet = Wallet::where('type', 'corporate')->first();

            if (!$corporateWallet) {
                throw new \Exception('Corporate wallet not found');
            }

            $query = FinancialLedger::where('destination_entity_type', 'wallet')
                ->where('destination_entity_id', $corporateWallet->id);

            // Apply filters
            if (isset($filters['type'])) {
                $query->where('type', $filters['type']);
            }
            if (isset($filters['date_from'])) {
                $query->where('created_at', '>=', $filters['date_from']);
            }
            if (isset($filters['date_to'])) {
                $query->where('created_at', '<=', $filters['date_to']);
            }
            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            $transactions = $query->orderBy('created_at', 'desc')
                ->paginate($filters['per_page'] ?? 15);

            return [
                'success' => true,
                'data' => [
                    'transactions' => $transactions,
                    'total_revenue' => $transactions->sum('amount')
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get corporate wallet history: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get corporate wallet history: ' . $e->getMessage()
            ];
        }
    }
} 