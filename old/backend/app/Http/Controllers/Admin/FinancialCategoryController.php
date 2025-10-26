<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FinancialCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = FinancialCategory::query();

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by parent
        if ($request->has('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }

        // Filter by company/chapter
        if ($request->has('is_company')) {
            $query->where('is_company_category', $request->boolean('is_company'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->with(['parent', 'company', 'chapter'])
                          ->orderBy('name')
                          ->paginate(10);

        return view('admin.financial.categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = FinancialCategory::all();
        return view('admin.financial.categories.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:income,expense,transfer,adjustment',
            'parent_id' => 'nullable|exists:financial_categories,id',
            'description' => 'nullable|string',
            'is_company_category' => 'required|boolean',
            'company_id' => 'required_if:is_company_category,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_category,false|exists:chapters,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $category = FinancialCategory::create([
                'name' => $request->name,
                'type' => $request->type,
                'parent_id' => $request->parent_id,
                'description' => $request->description,
                'is_company_category' => $request->is_company_category,
                'company_id' => $request->company_id,
                'chapter_id' => $request->chapter_id,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            DB::commit();
            return redirect()->route('admin.financial.categories.show', $category)
                ->with('success', 'Category created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error creating category: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(FinancialCategory $category)
    {
        $category->load(['parent', 'children', 'company', 'chapter', 'creator', 'updater']);
        
        $transactions = $category->transactions()
            ->with(['account', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->paginate(10);

        $summary = [
            'total_amount' => $category->total_amount,
            'transaction_count' => $category->transactions()->count(),
            'last_transaction' => $category->transactions()->latest()->first(),
        ];

        return view('admin.financial.categories.show', compact('category', 'transactions', 'summary'));
    }

    public function edit(FinancialCategory $category)
    {
        $categories = FinancialCategory::where('id', '!=', $category->id)->get();
        return view('admin.financial.categories.edit', compact('category', 'categories'));
    }

    public function update(Request $request, FinancialCategory $category)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:income,expense,transfer,adjustment',
            'parent_id' => 'nullable|exists:financial_categories,id',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Prevent circular reference
        if ($request->parent_id == $category->id) {
            return redirect()->back()
                ->with('error', 'A category cannot be its own parent.')
                ->withInput();
        }

        $category->update([
            'name' => $request->name,
            'type' => $request->type,
            'parent_id' => $request->parent_id,
            'description' => $request->description,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('admin.financial.categories.show', $category)
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(FinancialCategory $category)
    {
        if ($category->transactions()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete category with existing transactions.');
        }

        if ($category->children()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete category with subcategories.');
        }

        $category->delete();

        return redirect()->route('admin.financial.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    public function export(FinancialCategory $category)
    {
        $transactions = $category->transactions()
            ->with(['account', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        $data = [
            'category' => $category->toArray(),
            'transactions' => $transactions->toArray(),
            'summary' => [
                'total_amount' => $category->total_amount,
                'transaction_count' => $transactions->count(),
                'last_transaction' => $transactions->first()?->toArray(),
            ],
        ];

        return response()->json($data);
    }
} 