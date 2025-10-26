<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FinancialTransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = FinancialTransaction::query();

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by account
        if ($request->has('account_id')) {
            $query->where('account_id', $request->account_id);
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('transaction_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('transaction_date', '<=', $request->end_date);
        }

        // Filter by company/chapter
        if ($request->has('is_company')) {
            $query->where('is_company_transaction', $request->boolean('is_company'));
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $transactions = $query->with(['account', 'category', 'company', 'chapter', 'creator'])
                            ->orderBy('transaction_date', 'desc')
                            ->paginate(10);

        $accounts = FinancialAccount::active()->get();
        $categories = FinancialCategory::all();

        return view('admin.financial.transactions.index', compact('transactions', 'accounts', 'categories'));
    }

    public function create()
    {
        $accounts = FinancialAccount::active()->get();
        $categories = FinancialCategory::all();

        return view('admin.financial.transactions.create', compact('accounts', 'categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'account_id' => 'required|exists:financial_accounts,id',
            'type' => 'required|string|in:income,expense,transfer,adjustment',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'description' => 'required|string',
            'transaction_date' => 'required|date',
            'category_id' => 'required|exists:financial_categories,id',
            'reference_number' => 'nullable|string',
            'is_company_transaction' => 'required|boolean',
            'company_id' => 'required_if:is_company_transaction,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_transaction,false|exists:chapters,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $account = FinancialAccount::findOrFail($request->account_id);
            
            $transaction = FinancialTransaction::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'account_id' => $request->account_id,
                'type' => $request->type,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'description' => $request->description,
                'transaction_date' => $request->transaction_date,
                'category_id' => $request->category_id,
                'reference_number' => $request->reference_number,
                'is_company_transaction' => $request->is_company_transaction,
                'company_id' => $request->company_id,
                'chapter_id' => $request->chapter_id,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            // Update account balance
            $account->updateBalance();

            DB::commit();
            return redirect()->route('admin.financial.transactions.show', $transaction)
                ->with('success', 'Transaction created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error creating transaction: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(FinancialTransaction $transaction)
    {
        $transaction->load(['account', 'category', 'company', 'chapter', 'creator', 'updater', 'approver', 'reconciler']);
        
        return view('admin.financial.transactions.show', compact('transaction'));
    }

    public function edit(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending transactions can be edited.');
        }

        $accounts = FinancialAccount::active()->get();
        $categories = FinancialCategory::all();

        return view('admin.financial.transactions.edit', compact('transaction', 'accounts', 'categories'));
    }

    public function update(Request $request, FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending transactions can be edited.');
        }

        $validator = Validator::make($request->all(), [
            'type' => 'required|string|in:income,expense,transfer,adjustment',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'description' => 'required|string',
            'transaction_date' => 'required|date',
            'category_id' => 'required|exists:financial_categories,id',
            'reference_number' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();
        try {
            $oldAmount = $transaction->amount;
            
            $transaction->update([
                'type' => $request->type,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'description' => $request->description,
                'transaction_date' => $request->transaction_date,
                'category_id' => $request->category_id,
                'reference_number' => $request->reference_number,
                'updated_by' => auth()->id(),
            ]);

            // Update account balance
            $transaction->account->updateBalance();

            DB::commit();
            return redirect()->route('admin.financial.transactions.show', $transaction)
                ->with('success', 'Transaction updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error updating transaction: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending transactions can be deleted.');
        }

        DB::beginTransaction();
        try {
            $account = $transaction->account;
            $transaction->delete();
            $account->updateBalance();

            DB::commit();
            return redirect()->route('admin.financial.transactions.index')
                ->with('success', 'Transaction deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error deleting transaction: ' . $e->getMessage());
        }
    }

    public function approve(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending transactions can be approved.');
        }

        $transaction->approve(auth()->user());

        return redirect()->route('admin.financial.transactions.show', $transaction)
            ->with('success', 'Transaction approved successfully.');
    }

    public function reject(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'pending') {
            return redirect()->back()
                ->with('error', 'Only pending transactions can be rejected.');
        }

        $transaction->reject();

        return redirect()->route('admin.financial.transactions.show', $transaction)
            ->with('success', 'Transaction rejected successfully.');
    }

    public function reconcile(FinancialTransaction $transaction)
    {
        if ($transaction->status !== 'approved') {
            return redirect()->back()
                ->with('error', 'Only approved transactions can be reconciled.');
        }

        $transaction->reconcile(auth()->user());

        return redirect()->route('admin.financial.transactions.show', $transaction)
            ->with('success', 'Transaction reconciled successfully.');
    }

    public function export(Request $request)
    {
        $query = FinancialTransaction::query();

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->has('start_date')) {
            $query->where('transaction_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('transaction_date', '<=', $request->end_date);
        }

        $transactions = $query->with(['account', 'category', 'company', 'chapter', 'creator'])
                            ->orderBy('transaction_date', 'desc')
                            ->get();

        $data = [
            'transactions' => $transactions->toArray(),
            'summary' => [
                'total_income' => $transactions->where('type', 'income')->sum('amount'),
                'total_expense' => $transactions->where('type', 'expense')->sum('amount'),
                'net_amount' => $transactions->where('type', 'income')->sum('amount') - 
                               $transactions->where('type', 'expense')->sum('amount'),
            ],
        ];

        return response()->json($data);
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