<?php

namespace App\Services\Financial;

use App\Models\FinancialBudget;
use App\Models\FinancialBudgetItem;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    public function createBudget(array $data)
    {
        return DB::transaction(function () use ($data) {
            $budget = FinancialBudget::create([
                'name' => $data['name'],
                'fiscal_year' => $data['fiscal_year'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'total_amount' => $data['total_amount'],
                'currency' => $data['currency'],
                'description' => $data['description'] ?? null,
                'is_company_budget' => $data['is_company_budget'],
                'company_id' => $data['company_id'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                $budget->items()->create([
                    'category_id' => $item['category_id'],
                    'amount' => $item['amount'],
                    'description' => $item['description'] ?? null,
                    'is_company_item' => $data['is_company_budget'],
                    'company_id' => $data['company_id'] ?? null,
                    'chapter_id' => $data['chapter_id'] ?? null,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            }

            event('financial.budget.created', $budget);

            return $budget;
        });
    }

    public function updateBudget(FinancialBudget $budget, array $data)
    {
        if ($budget->status !== 'draft') {
            throw new \Exception('Only draft budgets can be updated.');
        }

        return DB::transaction(function () use ($budget, $data) {
            $budget->update([
                'name' => $data['name'],
                'fiscal_year' => $data['fiscal_year'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'total_amount' => $data['total_amount'],
                'currency' => $data['currency'],
                'description' => $data['description'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            // Delete existing items
            $budget->items()->delete();

            // Create new items
            foreach ($data['items'] as $item) {
                $budget->items()->create([
                    'category_id' => $item['category_id'],
                    'amount' => $item['amount'],
                    'description' => $item['description'] ?? null,
                    'is_company_item' => $budget->is_company_budget,
                    'company_id' => $budget->company_id,
                    'chapter_id' => $budget->chapter_id,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            }

            event('financial.budget.updated', $budget);

            return $budget;
        });
    }

    public function deleteBudget(FinancialBudget $budget)
    {
        if ($budget->status !== 'draft') {
            throw new \Exception('Only draft budgets can be deleted.');
        }

        return DB::transaction(function () use ($budget) {
            $budget->delete();
            event('financial.budget.deleted', $budget);
        });
    }

    public function approveBudget(FinancialBudget $budget)
    {
        if ($budget->status !== 'pending') {
            throw new \Exception('Only pending budgets can be approved.');
        }

        return DB::transaction(function () use ($budget) {
            $budget->approve(auth()->user());
            event('financial.budget.approved', $budget);
            return $budget;
        });
    }

    public function rejectBudget(FinancialBudget $budget)
    {
        if ($budget->status !== 'pending') {
            throw new \Exception('Only pending budgets can be rejected.');
        }

        return DB::transaction(function () use ($budget) {
            $budget->reject();
            event('financial.budget.rejected', $budget);
            return $budget;
        });
    }

    public function closeBudget(FinancialBudget $budget)
    {
        if ($budget->status !== 'approved') {
            throw new \Exception('Only approved budgets can be closed.');
        }

        return DB::transaction(function () use ($budget) {
            $budget->close();
            event('financial.budget.closed', $budget);
            return $budget;
        });
    }

    public function getBudgetSummary(FinancialBudget $budget)
    {
        return [
            'total_budget' => $budget->total_amount,
            'total_actual' => $budget->actual_amount,
            'total_variance' => $budget->variance_amount,
            'variance_percentage' => $budget->variance_percentage,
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
    }

    public function getBudgetComparison(FinancialBudget $budget)
    {
        $previousBudget = FinancialBudget::where('fiscal_year', '<', $budget->fiscal_year)
            ->where('is_company_budget', $budget->is_company_budget)
            ->where('company_id', $budget->company_id)
            ->where('chapter_id', $budget->chapter_id)
            ->orderBy('fiscal_year', 'desc')
            ->first();

        if (!$previousBudget) {
            return null;
        }

        return [
            'current' => [
                'fiscal_year' => $budget->fiscal_year,
                'total_amount' => $budget->total_amount,
                'actual_amount' => $budget->actual_amount,
            ],
            'previous' => [
                'fiscal_year' => $previousBudget->fiscal_year,
                'total_amount' => $previousBudget->total_amount,
                'actual_amount' => $previousBudget->actual_amount,
            ],
            'change' => [
                'total_amount' => $budget->total_amount - $previousBudget->total_amount,
                'actual_amount' => $budget->actual_amount - $previousBudget->actual_amount,
            ],
        ];
    }
} 