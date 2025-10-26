<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialInvoice;
use App\Models\FinancialPayment;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardService
{
    protected $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    public function getDashboardData(array $filters)
    {
        return [
            'summary' => $this->getSummary($filters),
            'recent_transactions' => $this->getRecentTransactions($filters),
            'account_balances' => $this->getAccountBalances($filters),
            'income_expense_chart' => $this->getIncomeExpenseChart($filters),
            'budget_status' => $this->getBudgetStatus($filters),
            'pending_invoices' => $this->getPendingInvoices($filters),
            'pending_payments' => $this->getPendingPayments($filters),
        ];
    }

    protected function getSummary(array $filters)
    {
        $query = FinancialTransaction::query()
            ->where('status', 'reconciled');

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_transaction', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $transactions = $query->get();

        return [
            'total_income' => $transactions->where('type', 'income')->sum('amount'),
            'total_expenses' => $transactions->where('type', 'expense')->sum('amount'),
            'net_income' => $transactions->where('type', 'income')->sum('amount') - $transactions->where('type', 'expense')->sum('amount'),
            'transaction_count' => $transactions->count(),
        ];
    }

    protected function getRecentTransactions(array $filters)
    {
        $query = FinancialTransaction::query()
            ->with(['account', 'category'])
            ->orderBy('transaction_date', 'desc')
            ->limit(10);

        if (isset($filters['is_company'])) {
            $query->where('is_company_transaction', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->get();
    }

    protected function getAccountBalances(array $filters)
    {
        $query = FinancialAccount::query();

        if (isset($filters['is_company'])) {
            $query->where('is_company_account', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->get()->map(function ($account) {
            return [
                'name' => $account->name,
                'type' => $account->account_type,
                'balance' => $account->balance,
                'currency' => $account->currency,
            ];
        });
    }

    protected function getIncomeExpenseChart(array $filters)
    {
        $query = FinancialTransaction::query()
            ->where('status', 'reconciled')
            ->whereIn('type', ['income', 'expense']);

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_transaction', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $transactions = $query->get();

        $data = [];
        $currentDate = Carbon::parse($filters['start_date']);
        $endDate = Carbon::parse($filters['end_date']);

        while ($currentDate <= $endDate) {
            $month = $currentDate->format('Y-m');
            $data[$month] = [
                'income' => 0,
                'expenses' => 0,
            ];

            $monthTransactions = $transactions->filter(function ($transaction) use ($currentDate) {
                return Carbon::parse($transaction->transaction_date)->format('Y-m') === $currentDate->format('Y-m');
            });

            $data[$month]['income'] = $monthTransactions->where('type', 'income')->sum('amount');
            $data[$month]['expenses'] = $monthTransactions->where('type', 'expense')->sum('amount');

            $currentDate->addMonth();
        }

        return $data;
    }

    protected function getBudgetStatus(array $filters)
    {
        $query = FinancialBudget::query()
            ->where('status', 'approved');

        if (isset($filters['is_company'])) {
            $query->where('is_company_budget', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $budgets = $query->with(['items'])->get();

        return $budgets->map(function ($budget) {
            return [
                'name' => $budget->name,
                'fiscal_year' => $budget->fiscal_year,
                'total_budgeted' => $budget->total_amount,
                'total_actual' => $budget->actual_amount,
                'variance' => $budget->variance_amount,
                'variance_percentage' => $budget->variance_percentage,
            ];
        });
    }

    protected function getPendingInvoices(array $filters)
    {
        $query = FinancialInvoice::query()
            ->where('status', 'sent');

        if (isset($filters['is_company'])) {
            $query->where('is_company_invoice', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->orderBy('due_date')->limit(5)->get();
    }

    protected function getPendingPayments(array $filters)
    {
        $query = FinancialPayment::query()
            ->where('status', 'pending');

        if (isset($filters['is_company'])) {
            $query->where('is_company_payment', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->orderBy('payment_date')->limit(5)->get();
    }
} 