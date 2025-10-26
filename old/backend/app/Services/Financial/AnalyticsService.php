<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialCategory;
use App\Models\FinancialBudget;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsService
{
    public function getTransactionTrends(array $filters)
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

        $transactions = $query->select(
            DB::raw('DATE_TRUNC(\'month\', transaction_date) as month'),
            'type',
            DB::raw('SUM(amount) as total')
        )
            ->groupBy('month', 'type')
            ->orderBy('month')
            ->get();

        return [
            'income' => $transactions->where('type', 'income')
                ->map(function ($item) {
                    return [
                        'month' => Carbon::parse($item->month)->format('Y-m'),
                        'amount' => $item->total,
                    ];
                }),
            'expenses' => $transactions->where('type', 'expense')
                ->map(function ($item) {
                    return [
                        'month' => Carbon::parse($item->month)->format('Y-m'),
                        'amount' => $item->total,
                    ];
                }),
        ];
    }

    public function getCategoryDistribution(array $filters)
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

        $transactions = $query->select('category_id', 'type', DB::raw('SUM(amount) as total'))
            ->groupBy('category_id', 'type')
            ->get();

        $categories = FinancialCategory::whereIn('id', $transactions->pluck('category_id'))->get();

        return [
            'income' => $transactions->where('type', 'income')
                ->map(function ($item) use ($categories) {
                    $category = $categories->firstWhere('id', $item->category_id);
                    return [
                        'category' => $category->name,
                        'amount' => $item->total,
                        'percentage' => 0, // Will be calculated after getting total
                    ];
                }),
            'expenses' => $transactions->where('type', 'expense')
                ->map(function ($item) use ($categories) {
                    $category = $categories->firstWhere('id', $item->category_id);
                    return [
                        'category' => $category->name,
                        'amount' => $item->total,
                        'percentage' => 0, // Will be calculated after getting total
                    ];
                }),
        ];
    }

    public function getBudgetPerformance(array $filters)
    {
        $query = FinancialBudget::query()
            ->where('status', 'approved');

        if (isset($filters['fiscal_year'])) {
            $query->where('fiscal_year', $filters['fiscal_year']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_budget', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $budgets = $query->with(['items.category'])->get();

        return $budgets->map(function ($budget) {
            return [
                'budget' => [
                    'name' => $budget->name,
                    'fiscal_year' => $budget->fiscal_year,
                ],
                'performance' => [
                    'total_budgeted' => $budget->total_amount,
                    'total_actual' => $budget->actual_amount,
                    'variance' => $budget->variance_amount,
                    'variance_percentage' => $budget->variance_percentage,
                ],
                'items' => $budget->items->map(function ($item) {
                    return [
                        'category' => $item->category->name,
                        'budgeted' => $item->amount,
                        'actual' => $item->actual_amount,
                        'variance' => $item->variance_amount,
                        'variance_percentage' => $item->variance_percentage,
                    ];
                }),
            ];
        });
    }

    public function getCashFlowForecast(array $filters)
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

        $transactions = $query->select(
            DB::raw('DATE_TRUNC(\'month\', transaction_date) as month'),
            DB::raw('SUM(CASE WHEN type = \'income\' THEN amount ELSE 0 END) as income'),
            DB::raw('SUM(CASE WHEN type = \'expense\' THEN amount ELSE 0 END) as expenses')
        )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $transactions->map(function ($item) {
            return [
                'month' => Carbon::parse($item->month)->format('Y-m'),
                'income' => $item->income,
                'expenses' => $item->expenses,
                'net_cash_flow' => $item->income - $item->expenses,
            ];
        });
    }

    public function getKeyMetrics(array $filters)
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

        $transactions = $query->select(
            DB::raw('SUM(CASE WHEN type = \'income\' THEN amount ELSE 0 END) as total_income'),
            DB::raw('SUM(CASE WHEN type = \'expense\' THEN amount ELSE 0 END) as total_expenses'),
            DB::raw('COUNT(DISTINCT CASE WHEN type = \'income\' THEN id END) as income_count'),
            DB::raw('COUNT(DISTINCT CASE WHEN type = \'expense\' THEN id END) as expense_count')
        )->first();

        return [
            'total_income' => $transactions->total_income,
            'total_expenses' => $transactions->total_expenses,
            'net_income' => $transactions->total_income - $transactions->total_expenses,
            'income_count' => $transactions->income_count,
            'expense_count' => $transactions->expense_count,
            'average_income' => $transactions->income_count > 0 ? $transactions->total_income / $transactions->income_count : 0,
            'average_expense' => $transactions->expense_count > 0 ? $transactions->total_expenses / $transactions->expense_count : 0,
        ];
    }
} 