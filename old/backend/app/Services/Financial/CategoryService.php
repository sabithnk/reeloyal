<?php

namespace App\Services\Financial;

use App\Models\FinancialCategory;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function createCategory(array $data)
    {
        return DB::transaction(function () use ($data) {
            $category = FinancialCategory::create([
                'name' => $data['name'],
                'type' => $data['type'],
                'parent_id' => $data['parent_id'] ?? null,
                'description' => $data['description'] ?? null,
                'is_company_category' => $data['is_company_category'],
                'company_id' => $data['company_id'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            event('financial.category.created', $category);

            return $category;
        });
    }

    public function updateCategory(FinancialCategory $category, array $data)
    {
        if ($data['parent_id'] == $category->id) {
            throw new \Exception('A category cannot be its own parent.');
        }

        return DB::transaction(function () use ($category, $data) {
            $category->update([
                'name' => $data['name'],
                'type' => $data['type'],
                'parent_id' => $data['parent_id'] ?? null,
                'description' => $data['description'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            event('financial.category.updated', $category);

            return $category;
        });
    }

    public function deleteCategory(FinancialCategory $category)
    {
        if ($category->transactions()->exists()) {
            throw new \Exception('Cannot delete category with existing transactions.');
        }

        if ($category->children()->exists()) {
            throw new \Exception('Cannot delete category with subcategories.');
        }

        return DB::transaction(function () use ($category) {
            $category->delete();
            event('financial.category.deleted', $category);
        });
    }

    public function getCategoryTree($isCompany = false)
    {
        $query = FinancialCategory::query()
            ->where('is_company_category', $isCompany)
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->orderBy('name');
            }])
            ->orderBy('name');

        return $query->get();
    }

    public function getCategorySummary(FinancialCategory $category)
    {
        $transactions = $category->transactions()
            ->select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->get();

        return [
            'total_amount' => $category->total_amount,
            'transaction_count' => $category->transactions()->count(),
            'last_transaction' => $category->transactions()->latest()->first(),
            'by_type' => [
                'income' => $transactions->where('type', 'income')->sum('total'),
                'expense' => $transactions->where('type', 'expense')->sum('total'),
            ],
        ];
    }

    public function getCategoryTransactions(FinancialCategory $category, array $filters = [])
    {
        $query = $category->transactions()->with(['account', 'creator']);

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

        return $query->orderBy('transaction_date', 'desc')->paginate(10);
    }
} 