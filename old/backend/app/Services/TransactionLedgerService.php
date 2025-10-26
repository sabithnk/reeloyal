<?php

namespace App\Services;

use App\Models\FinancialLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionLedgerService
{
    /**
     * Record a new ledger entry
     */
    public function recordEntry(array $data): FinancialLedger
    {
        try {
            return FinancialLedger::create($data);
        } catch (\Exception $e) {
            Log::error('Failed to record ledger entry: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get entity summary
     */
    public function getEntitySummary($entity): array
    {
        try {
            $entityType = get_class($entity);
            $entityId = $entity->id;

            // Get total credits
            $totalCredits = FinancialLedger::where('destination_entity_type', $entityType)
                ->where('destination_entity_id', $entityId)
                ->where('status', 'completed')
                ->sum('amount');

            // Get total debits
            $totalDebits = FinancialLedger::where('source_entity_type', $entityType)
                ->where('source_entity_id', $entityId)
                ->where('status', 'completed')
                ->sum('amount');

            // Get transactions by type
            $transactionsByType = FinancialLedger::where(function ($query) use ($entityType, $entityId) {
                $query->where(function ($q) use ($entityType, $entityId) {
                    $q->where('source_entity_type', $entityType)
                        ->where('source_entity_id', $entityId);
                })->orWhere(function ($q) use ($entityType, $entityId) {
                    $q->where('destination_entity_type', $entityType)
                        ->where('destination_entity_id', $entityId);
                });
            })
                ->where('status', 'completed')
                ->select('type', DB::raw('SUM(CASE WHEN source_entity_type = ? AND source_entity_id = ? THEN -amount ELSE amount END) as total'))
                ->setBindings([$entityType, $entityId])
                ->groupBy('type')
                ->get();

            return [
                'success' => true,
                'data' => [
                    'total_credits' => $totalCredits,
                    'total_debits' => $totalDebits,
                    'net_balance' => $totalCredits - $totalDebits,
                    'transactions_by_type' => $transactionsByType
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get entity summary: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get entity summary: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get entity transactions
     */
    public function getEntityTransactions($entity, array $filters = []): array
    {
        try {
            $entityType = get_class($entity);
            $entityId = $entity->id;

            $query = FinancialLedger::where(function ($query) use ($entityType, $entityId) {
                $query->where(function ($q) use ($entityType, $entityId) {
                    $q->where('source_entity_type', $entityType)
                        ->where('source_entity_id', $entityId);
                })->orWhere(function ($q) use ($entityType, $entityId) {
                    $q->where('destination_entity_type', $entityType)
                        ->where('destination_entity_id', $entityId);
                });
            });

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
                    'summary' => $this->getEntitySummary($entity)['data']
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get entity transactions: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get entity transactions: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get ledger statistics
     */
    public function getLedgerStatistics(array $filters = []): array
    {
        try {
            $query = FinancialLedger::query();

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

            // Get total transactions
            $totalTransactions = $query->count();

            // Get total amount
            $totalAmount = $query->sum('amount');

            // Get transactions by type
            $transactionsByType = $query->select('type', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
                ->groupBy('type')
                ->get();

            // Get transactions by status
            $transactionsByStatus = $query->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
                ->groupBy('status')
                ->get();

            return [
                'success' => true,
                'data' => [
                    'total_transactions' => $totalTransactions,
                    'total_amount' => $totalAmount,
                    'transactions_by_type' => $transactionsByType,
                    'transactions_by_status' => $transactionsByStatus
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get ledger statistics: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get ledger statistics: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Reverse a ledger entry
     */
    public function reverseEntry(FinancialLedger $entry, string $reason): array
    {
        try {
            DB::beginTransaction();

            // Create reversal entry
            $reversalEntry = $this->recordEntry([
                'transaction_id' => 'REV_' . $entry->transaction_id,
                'type' => $entry->type . '_reversal',
                'amount' => -$entry->amount,
                'source_entity_type' => $entry->destination_entity_type,
                'source_entity_id' => $entry->destination_entity_id,
                'destination_entity_type' => $entry->source_entity_type,
                'destination_entity_id' => $entry->source_entity_id,
                'status' => 'completed',
                'metadata' => [
                    'original_transaction_id' => $entry->transaction_id,
                    'reversal_reason' => $reason
                ]
            ]);

            // Update original entry
            $entry->status = 'reversed';
            $entry->metadata = array_merge($entry->metadata ?? [], [
                'reversed_at' => now(),
                'reversal_reason' => $reason,
                'reversal_transaction_id' => $reversalEntry->transaction_id
            ]);
            $entry->save();

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'original_entry' => $entry,
                    'reversal_entry' => $reversalEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reverse ledger entry: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to reverse ledger entry: ' . $e->getMessage()
            ];
        }
    }
} 