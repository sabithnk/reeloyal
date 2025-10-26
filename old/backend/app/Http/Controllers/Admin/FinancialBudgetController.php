<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialBudget;
use App\Models\FinancialCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FinancialBudgetController extends Controller
{
    public function index(Request $request)
    {
        $query = FinancialBudget::query();

        // Filter by fiscal year
        if ($request->has('fiscal_year')) {
            $query->where('fiscal_year', $request->fiscal_year);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by company/chapter
        if ($request->has('is_company')) {
            $query->where('is_company_budget', $request->boolean('is_company'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $budgets = $query->with(['company', 'chapter'])
                        ->orderBy('fiscal_year', 'desc')
                        ->orderBy('created_at', 'desc')
                        ->paginate(10);

        return view('admin.financial.budgets.index', compact('budgets'));
    }

    public function create()
    {
        $categories = FinancialCategory::all();
        return view('admin.financial.budgets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'fiscal_year' => 'required|string|max:4',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'total_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'description' => 'nullable|string',
            'is_company_budget' => 'required|boolean',
            'company_id' => 'required_if:is_company_budget,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_budget,false|exists:chapters,id',
            'items' => 'required|array|min:1',
            'items.*.category_id' => 'required|exists:financial_categories,id',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $budget = FinancialBudget::create([
                'name' => $request->name,
                'fiscal_year' => $request->fiscal_year,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'total_amount' => $request->total_amount,
                'currency' => $request->currency,
                'description' => $request->description,
                'is_company_budget' => $request->is_company_budget,
                'company_id' => $request->company_id,
                'chapter_id' => $request->chapter_id,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                $budget->items()->create([
                    'category_id' => $item['category_id'],
                    'amount' => $item['amount'],
                    'description' => $item['description'] ?? null,
                    'is_company_item' => $request->is_company_budget,
                    'company_id' => $request->company_id,
                    'chapter_id' => $request->chapter_id,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            }

            DB::commit();
            return redirect()->route('admin.financial.budgets.show', $budget)
                ->with('success', 'Budget created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error creating budget: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(FinancialBudget $budget)
    {
        $budget->load(['company', 'chapter', 'creator', 'updater', 'approver', 'items.category']);
        
        $summary = [
            'total_budget' => $budget->total_amount,
            'total_actual' => $budget->actual_amount,
            'total_variance' => $budget->variance_amount,
            'variance_percentage' => $budget->variance_percentage,
        ];

        return view('admin.financial.budgets.show', compact('budget', 'summary'));
    }

    public function edit(FinancialBudget $budget)
    {
        if ($budget->status !== 'draft') {
            return redirect()->back()
                ->with('error', 'Only draft budgets can be edited.');
        }

        $categories = FinancialCategory::all();
        return view('admin.financial.budgets.edit', compact('budget', 'categories'));
    }

    public function update(Request $request, FinancialBudget $budget)
    {
        if ($budget->status !== 'draft') {
            return redirect()->back()
                ->with('error', 'Only draft budgets can be edited.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'fiscal_year' => 'required|string|max:4',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'total_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'description' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.category_id' => 'required|exists:financial_categories,id',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $budget->update([
                'name' => $request->name,
                'fiscal_year' => $request->fiscal_year,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'total_amount' => $request->total_amount,
                'currency' => $request->currency,
                'description' => $request->description,
                'updated_by' => auth()->id(),
            ]);

            // Delete existing items
            $budget->items()->delete();

            // Create new items
            foreach ($request->items as $item) {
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

            DB::commit();
            return redirect()->route('admin.financial.budgets.show', $budget)
                ->with('success', 'Budget updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error updating budget: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(FinancialBudget $budget)
    {
        if ($budget->status !== 'draft') {
            return redirect()->back()
                ->with('error', 'Only draft budgets can be deleted.');
        }

        $budget->delete();

        return redirect()->route('admin.financial.budgets.index')
            ->with('success', 'Budget deleted successfully.');
    }

    public function approve(FinancialBudget $budget)
    {
        if ($budget->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending budgets can be approved.');
        }

        $budget->approve(auth()->user());

        return redirect()->route('admin.financial.budgets.show', $budget)
            ->with('success', 'Budget approved successfully.');
    }

    public function reject(FinancialBudget $budget)
    {
        if ($budget->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending budgets can be rejected.');
        }

        $budget->reject();

        return redirect()->route('admin.financial.budgets.show', $budget)
            ->with('success', 'Budget rejected successfully.');
    }

    public function close(FinancialBudget $budget)
    {
        if ($budget->status !== 'approved') {
            return redirect()->back()
                ->with('error', 'Only approved budgets can be closed.');
        }

        $budget->close();

        return redirect()->route('admin.financial.budgets.show', $budget)
            ->with('success', 'Budget closed successfully.');
    }

    public function export(FinancialBudget $budget)
    {
        $budget->load(['company', 'chapter', 'items.category']);

        $data = [
            'budget' => $budget->toArray(),
            'summary' => [
                'total_budget' => $budget->total_amount,
                'total_actual' => $budget->actual_amount,
                'total_variance' => $budget->variance_amount,
                'variance_percentage' => $budget->variance_percentage,
            ],
        ];

        return response()->json($data);
    }
} 