<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChapterEvent;
use App\Models\EventBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventBudgetController extends Controller
{
    public function index(ChapterEvent $event)
    {
        $budgets = $event->budgets()
            ->with('approver')
            ->latest()
            ->paginate(10);

        $stats = [
            'total_income' => $event->budgets()->where('type', 'income')->where('status', 'paid')->sum('amount'),
            'total_expenses' => $event->budgets()->where('type', 'expense')->where('status', 'paid')->sum('amount'),
            'pending_approvals' => $event->budgets()->where('status', 'pending')->count(),
            'category_distribution' => $event->budgets()
                ->where('status', 'paid')
                ->selectRaw('category, type, SUM(amount) as total')
                ->groupBy('category', 'type')
                ->get()
                ->groupBy('type')
                ->map(function ($items) {
                    return $items->pluck('total', 'category');
                })
        ];

        return view('admin.chapters.events.budgets.index', compact('event', 'budgets', 'stats'));
    }

    public function create(ChapterEvent $event)
    {
        return view('admin.chapters.events.budgets.create', compact('event'));
    }

    public function store(Request $request, ChapterEvent $event)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'type' => 'required|in:income,expense',
            'payment_method' => 'nullable|string',
            'payment_reference' => 'nullable|string',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'receipt' => 'nullable|file|max:2048',
            'is_recurring' => 'boolean',
            'recurrence_pattern' => 'nullable|array'
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store('budget-receipts', 'public');
        }

        $budget = $event->budgets()->create($validated);

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Budget item created successfully.');
    }

    public function show(ChapterEvent $event, EventBudget $budget)
    {
        $budget->load('approver', 'transactions');

        return view('admin.chapters.events.budgets.show', compact('event', 'budget'));
    }

    public function edit(ChapterEvent $event, EventBudget $budget)
    {
        return view('admin.chapters.events.budgets.edit', compact('event', 'budget'));
    }

    public function update(Request $request, ChapterEvent $event, EventBudget $budget)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'payment_method' => 'nullable|string',
            'payment_reference' => 'nullable|string',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'receipt' => 'nullable|file|max:2048',
            'is_recurring' => 'boolean',
            'recurrence_pattern' => 'nullable|array'
        ]);

        if ($request->hasFile('receipt')) {
            if ($budget->receipt_path) {
                Storage::disk('public')->delete($budget->receipt_path);
            }
            $validated['receipt_path'] = $request->file('receipt')->store('budget-receipts', 'public');
        }

        $budget->update($validated);

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Budget item updated successfully.');
    }

    public function destroy(ChapterEvent $event, EventBudget $budget)
    {
        if ($budget->receipt_path) {
            Storage::disk('public')->delete($budget->receipt_path);
        }

        $budget->delete();

        return redirect()
            ->route('admin.chapters.events.budgets.index', $event)
            ->with('success', 'Budget item deleted successfully.');
    }

    public function approve(ChapterEvent $event, EventBudget $budget)
    {
        $budget->approve();

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Budget item approved successfully.');
    }

    public function reject(ChapterEvent $event, EventBudget $budget)
    {
        $budget->reject();

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Budget item rejected successfully.');
    }

    public function markAsPaid(ChapterEvent $event, EventBudget $budget)
    {
        $budget->markAsPaid();

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Budget item marked as paid successfully.');
    }

    public function addTransaction(Request $request, ChapterEvent $event, EventBudget $budget)
    {
        $validated = $request->validate([
            'transaction_type' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'payment_method' => 'required|string',
            'payment_reference' => 'nullable|string',
            'transaction_date' => 'required|date',
            'description' => 'nullable|string',
            'receipt' => 'nullable|file|max:2048',
            'notes' => 'nullable|string'
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store('transaction-receipts', 'public');
        }

        $validated['created_by'] = auth()->id();

        $budget->transactions()->create($validated);

        return redirect()
            ->route('admin.chapters.events.budgets.show', [$event, $budget])
            ->with('success', 'Transaction added successfully.');
    }

    public function export(ChapterEvent $event)
    {
        $budgets = $event->budgets()
            ->with('approver')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'category' => $item->category,
                    'type' => $item->type,
                    'amount' => $item->amount,
                    'currency' => $item->currency,
                    'status' => $item->status,
                    'payment_method' => $item->payment_method,
                    'payment_reference' => $item->payment_reference,
                    'payment_date' => $item->payment_date ? $item->payment_date->format('Y-m-d') : null,
                    'approved_by' => $item->approver ? $item->approver->name : null,
                    'approved_at' => $item->approved_at ? $item->approved_at->format('Y-m-d H:i:s') : null,
                    'transactions' => $item->transactions->count()
                ];
            });

        return response()->json($budgets);
    }
} 