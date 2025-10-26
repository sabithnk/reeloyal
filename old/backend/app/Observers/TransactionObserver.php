<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Events\TransactionCompleted;
use Illuminate\Support\Facades\Log;

class TransactionObserver
{
    /**
     * Handle the Transaction "created" event.
     */
    public function created(Transaction $transaction)
    {
        // No action needed on creation
    }

    /**
     * Handle the Transaction "updated" event.
     */
    public function updated(Transaction $transaction)
    {
        try {
            // Check if transaction was just completed
            if ($transaction->isDirty('status') && $transaction->status === 'completed') {
                event(new TransactionCompleted($transaction));
            }

            Log::info('Transaction updated', [
                'transaction_id' => $transaction->id,
                'changes' => $transaction->getDirty()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle transaction update', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle the Transaction "deleted" event.
     */
    public function deleted(Transaction $transaction)
    {
        try {
            // Clean up transaction-related gamification data
            // Note: We don't delete lucky draw tickets as they represent historical participation
            // But we should mark them as invalid if needed

            Log::info('Transaction deleted', [
                'transaction_id' => $transaction->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle transaction deletion', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 