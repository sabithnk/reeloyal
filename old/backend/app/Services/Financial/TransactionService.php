<?php

namespace App\Services\Financial;

use App\Models\FinancialTransaction;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function createTransaction(array $data)
    {
        return DB::transaction(function () use ($data) {
            $account = FinancialAccount::findOrFail($data['account_id']);
            
            $transaction = FinancialTransaction::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'account_id' => $data['account_id'],
                'type' => $data['type'],
                'amount' => $data['amount'],
                'currency' => $data['currency'],
                'description' => $data['description'],
                'transaction_date' => $data['transaction_date'],
                'category_id' => $data['category_id'],
                'reference_number' => $data['reference_number'] ?? null,
                'is_company_transaction' => $data['is_company_transaction'],
                'company_id' => $data['company_id'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            // Update account balance
            $account->updateBalance();

            event('financial.transaction.created', $transaction);

            return $transaction;
        });
    }

    public function updateTransaction(FinancialTransaction $transaction, array $data)
    {
        if ($transaction->status !== 'pending') {
            throw new \Exception('Only pending transactions can be updated.');
        }

        return DB::transaction(function () use ($transaction, $data) {
            $oldAmount = $transaction->amount;
            
            $transaction->update([
                'type' => $data['type'],
                'amount' => $data['amount'],
                'currency' => $data['currency'],
                'description' => $data['description'],
                'transaction_date' => $data['transaction_date'],
                'category_id' => $data['category_id'],
                'reference_number' => $data['reference_number'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            // Update account balance
            $transaction->account->updateBalance();

            event('financial.transaction.updated', $transaction);

            return $transaction;
        });
    }

    public function deleteTransaction(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            throw new \Exception('Only pending transactions can be deleted.');
        }

        return DB::transaction(function () use ($transaction) {
            $account = $transaction->account;
            $transaction->delete();
            $account->updateBalance();

            event('financial.transaction.deleted', $transaction);
        });
    }

    public function approveTransaction(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            throw new \Exception('Only pending transactions can be approved.');
        }

        return DB::transaction(function () use ($transaction) {
            $transaction->approve(auth()->user());
            event('financial.transaction.approved', $transaction);
            return $transaction;
        });
    }

    public function rejectTransaction(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            throw new \Exception('Only pending transactions can be rejected.');
        }

        return DB::transaction(function () use ($transaction) {
            $transaction->reject();
            event('financial.transaction.rejected', $transaction);
            return $transaction;
        });
    }

    public function reconcileTransaction(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'approved') {
            throw new \Exception('Only approved transactions can be reconciled.');
        }

        return DB::transaction(function () use ($transaction) {
            $transaction->reconcile(auth()->user());
            event('financial.transaction.reconciled', $transaction);
            return $transaction;
        });
    }

    public function getTransactionSummary(array $filters = [])
    {
        $query = FinancialTransaction::query();

        if (isset($filters['account_id'])) {
            $query->where('account_id', $filters['account_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $transactions = $query->select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->get();

        return [
            'total_income' => $transactions->where('type', 'income')->sum('total'),
            'total_expense' => $transactions->where('type', 'expense')->sum('total'),
            'net_amount' => $transactions->where('type', 'income')->sum('total') - 
                           $transactions->where('type', 'expense')->sum('total'),
        ];
    }

    private function generateTransactionNumber()
    {
        $prefix = 'TRX';
        $date = now()->format('Ymd');
        $lastTransaction = FinancialTransaction::where('transaction_number', 'like', "{$prefix}{$date}%")
            ->orderBy('transaction_number', 'desc')
            ->first();

        if ($lastTransaction) {
            $sequence = (int) substr($lastTransaction->transaction_number, -4) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
} 