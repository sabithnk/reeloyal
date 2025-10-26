<?php

namespace App\Services\Financial;

use App\Models\FinancialTransaction;
use App\Models\FinancialTaxRate;
use App\Models\FinancialTaxCategory;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TaxService
{
    public function calculateTax(FinancialTransaction $transaction, $taxCategoryId = null)
    {
        $taxRate = $this->getApplicableTaxRate($transaction, $taxCategoryId);
        
        if (!$taxRate) {
            return [
                'tax_amount' => 0,
                'tax_rate' => 0,
                'tax_category' => null,
            ];
        }

        $taxAmount = $transaction->amount * ($taxRate->rate / 100);

        return [
            'tax_amount' => $taxAmount,
            'tax_rate' => $taxRate->rate,
            'tax_category' => $taxRate->category,
        ];
    }

    public function getApplicableTaxRate(FinancialTransaction $transaction, $taxCategoryId = null)
    {
        $query = FinancialTaxRate::query()
            ->where('is_active', true)
            ->where('effective_date', '<=', $transaction->transaction_date)
            ->where(function ($query) use ($transaction) {
                $query->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', $transaction->transaction_date);
            });

        if ($taxCategoryId) {
            $query->where('tax_category_id', $taxCategoryId);
        }

        if ($transaction->is_company_transaction) {
            $query->where('is_company_tax', true)
                ->where('company_id', $transaction->company_id);
        } else {
            $query->where('is_company_tax', false)
                ->where('chapter_id', $transaction->chapter_id);
        }

        return $query->orderBy('effective_date', 'desc')->first();
    }

    public function getTaxCategories($isCompany = false, $companyId = null, $chapterId = null)
    {
        $query = FinancialTaxCategory::query()
            ->where('is_active', true);

        if ($isCompany) {
            $query->where('is_company_tax', true)
                ->where('company_id', $companyId);
        } else {
            $query->where('is_company_tax', false)
                ->where('chapter_id', $chapterId);
        }

        return $query->get();
    }

    public function createTaxRate(array $data)
    {
        return FinancialTaxRate::create([
            'tax_category_id' => $data['tax_category_id'],
            'rate' => $data['rate'],
            'effective_date' => $data['effective_date'],
            'expiry_date' => $data['expiry_date'] ?? null,
            'description' => $data['description'] ?? null,
            'is_company_tax' => $data['is_company_tax'],
            'company_id' => $data['company_id'] ?? null,
            'chapter_id' => $data['chapter_id'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function updateTaxRate(FinancialTaxRate $taxRate, array $data)
    {
        $taxRate->update([
            'rate' => $data['rate'] ?? $taxRate->rate,
            'effective_date' => $data['effective_date'] ?? $taxRate->effective_date,
            'expiry_date' => $data['expiry_date'] ?? $taxRate->expiry_date,
            'description' => $data['description'] ?? $taxRate->description,
            'is_active' => $data['is_active'] ?? $taxRate->is_active,
        ]);

        return $taxRate;
    }

    public function getTaxReport(array $filters)
    {
        $query = FinancialTransaction::query()
            ->where('status', 'reconciled')
            ->whereHas('taxRate');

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

        $transactions = $query->with(['taxRate.category'])->get();

        $report = [
            'total_taxable_amount' => 0,
            'total_tax_amount' => 0,
            'by_category' => [],
            'by_period' => [],
        ];

        foreach ($transactions as $transaction) {
            $taxAmount = $transaction->amount * ($transaction->taxRate->rate / 100);
            $period = Carbon::parse($transaction->transaction_date)->format('Y-m');

            // Update totals
            $report['total_taxable_amount'] += $transaction->amount;
            $report['total_tax_amount'] += $taxAmount;

            // Update by category
            $categoryId = $transaction->taxRate->category->id;
            if (!isset($report['by_category'][$categoryId])) {
                $report['by_category'][$categoryId] = [
                    'category' => $transaction->taxRate->category->name,
                    'taxable_amount' => 0,
                    'tax_amount' => 0,
                ];
            }
            $report['by_category'][$categoryId]['taxable_amount'] += $transaction->amount;
            $report['by_category'][$categoryId]['tax_amount'] += $taxAmount;

            // Update by period
            if (!isset($report['by_period'][$period])) {
                $report['by_period'][$period] = [
                    'taxable_amount' => 0,
                    'tax_amount' => 0,
                ];
            }
            $report['by_period'][$period]['taxable_amount'] += $transaction->amount;
            $report['by_period'][$period]['tax_amount'] += $taxAmount;
        }

        // Convert associative arrays to indexed arrays
        $report['by_category'] = array_values($report['by_category']);
        $report['by_period'] = collect($report['by_period'])
            ->map(function ($data, $period) {
                return array_merge(['period' => $period], $data);
            })
            ->values()
            ->all();

        return $report;
    }

    public function validateTaxRate(array $data)
    {
        $query = FinancialTaxRate::query()
            ->where('tax_category_id', $data['tax_category_id'])
            ->where('is_company_tax', $data['is_company_tax']);

        if ($data['is_company_tax']) {
            $query->where('company_id', $data['company_id']);
        } else {
            $query->where('chapter_id', $data['chapter_id']);
        }

        // Check for overlapping effective dates
        $overlapping = $query->where(function ($query) use ($data) {
            $query->whereBetween('effective_date', [$data['effective_date'], $data['expiry_date'] ?? '9999-12-31'])
                ->orWhereBetween('expiry_date', [$data['effective_date'], $data['expiry_date'] ?? '9999-12-31'])
                ->orWhere(function ($query) use ($data) {
                    $query->where('effective_date', '<=', $data['effective_date'])
                        ->where(function ($query) use ($data) {
                            $query->whereNull('expiry_date')
                                ->orWhere('expiry_date', '>=', $data['effective_date']);
                        });
                });
        })->exists();

        if ($overlapping) {
            throw new \Exception('Tax rate with overlapping effective dates already exists.');
        }

        return true;
    }
} 