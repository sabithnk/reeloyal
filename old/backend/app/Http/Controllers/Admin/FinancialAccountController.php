<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FinancialAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = FinancialAccount::query();

        // Filter by type
        if ($request->has('type')) {
            $query->where('account_type', $request->type);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by company/chapter
        if ($request->has('is_company')) {
            $query->where('is_company_account', $request->boolean('is_company'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $accounts = $query->with(['company', 'chapter'])
                         ->orderBy('created_at', 'desc')
                         ->paginate(10);

        return view('admin.financial.accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('admin.financial.accounts.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'account_number' => 'required|string|unique:financial_accounts',
            'account_type' => 'required|string|in:bank,cash,credit,investment,other',
            'currency' => 'required|string|size:3',
            'opening_balance' => 'required|numeric|min:0',
            'opening_date' => 'required|date',
            'description' => 'nullable|string',
            'is_company_account' => 'required|boolean',
            'company_id' => 'required_if:is_company_account,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_account,false|exists:chapters,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $account = FinancialAccount::create([
                'name' => $request->name,
                'account_number' => $request->account_number,
                'account_type' => $request->account_type,
                'currency' => $request->currency,
                'balance' => $request->opening_balance,
                'opening_balance' => $request->opening_balance,
                'opening_date' => $request->opening_date,
                'description' => $request->description,
                'is_company_account' => $request->is_company_account,
                'company_id' => $request->company_id,
                'chapter_id' => $request->chapter_id,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            DB::commit();
            return redirect()->route('admin.financial.accounts.show', $account)
                ->with('success', 'Account created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error creating account: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(FinancialAccount $account)
    {
        $account->load(['company', 'chapter', 'creator', 'updater']);
        
        $transactions = $account->transactions()
            ->with(['category', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->paginate(10);

        $summary = [
            'total_income' => $account->transactions()
                ->where('type', 'income')
                ->sum('amount'),
            'total_expense' => $account->transactions()
                ->where('type', 'expense')
                ->sum('amount'),
            'pending_transactions' => $account->transactions()
                ->where('status', 'pending')
                ->count(),
        ];

        return view('admin.financial.accounts.show', compact('account', 'transactions', 'summary'));
    }

    public function edit(FinancialAccount $account)
    {
        return view('admin.financial.accounts.edit', compact('account'));
    }

    public function update(Request $request, FinancialAccount $account)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'account_type' => 'required|string|in:bank,cash,credit,investment,other',
            'currency' => 'required|string|size:3',
            'status' => 'required|string|in:active,inactive,closed',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $account->update([
            'name' => $request->name,
            'account_type' => $request->account_type,
            'currency' => $request->currency,
            'status' => $request->status,
            'description' => $request->description,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('admin.financial.accounts.show', $account)
            ->with('success', 'Account updated successfully.');
    }

    public function destroy(FinancialAccount $account)
    {
        if ($account->transactions()->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete account with existing transactions.');
        }

        $account->delete();

        return redirect()->route('admin.financial.accounts.index')
            ->with('success', 'Account deleted successfully.');
    }

    public function export(FinancialAccount $account)
    {
        $transactions = $account->transactions()
            ->with(['category', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        $data = [
            'account' => $account->toArray(),
            'transactions' => $transactions->toArray(),
            'summary' => [
                'total_income' => $transactions->where('type', 'income')->sum('amount'),
                'total_expense' => $transactions->where('type', 'expense')->sum('amount'),
                'current_balance' => $account->balance,
            ],
        ];

        return response()->json($data);
    }

    public function reconcile(FinancialAccount $account)
    {
        $account->updateBalance();

        return redirect()->route('admin.financial.accounts.show', $account)
            ->with('success', 'Account reconciled successfully.');
    }
} 