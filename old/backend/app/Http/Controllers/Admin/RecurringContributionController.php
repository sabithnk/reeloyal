<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecurringContributionRequest;
use App\Http\Resources\RecurringContributionResource;
use App\Models\RecurringContribution;
use App\Services\RecurringContributionService;
use Illuminate\Http\Request;

class RecurringContributionController extends Controller
{
    protected $recurringContributionService;

    public function __construct(RecurringContributionService $recurringContributionService)
    {
        $this->recurringContributionService = $recurringContributionService;
    }

    public function index()
    {
        $recurringContributions = RecurringContribution::with(['member', 'contributionType'])
            ->latest()
            ->paginate(10);

        return view('admin.recurring-contributions.index', [
            'recurringContributions' => $recurringContributions
        ]);
    }

    public function create()
    {
        return view('admin.recurring-contributions.create');
    }

    public function store(RecurringContributionRequest $request)
    {
        $recurringContribution = $this->recurringContributionService->createRecurringContribution(
            $request->validated()
        );

        return redirect()
            ->route('admin.recurring-contributions.show', $recurringContribution)
            ->with('success', 'Recurring contribution created successfully.');
    }

    public function show(RecurringContribution $recurringContribution)
    {
        $recurringContribution->load(['member', 'contributionType', 'contributions']);
        $stats = $this->recurringContributionService->getRecurringContributionStats($recurringContribution);

        return view('admin.recurring-contributions.show', [
            'recurringContribution' => $recurringContribution,
            'stats' => $stats
        ]);
    }

    public function edit(RecurringContribution $recurringContribution)
    {
        return view('admin.recurring-contributions.edit', [
            'recurringContribution' => $recurringContribution
        ]);
    }

    public function update(RecurringContributionRequest $request, RecurringContribution $recurringContribution)
    {
        $this->recurringContributionService->updateRecurringContribution(
            $recurringContribution,
            $request->validated()
        );

        return redirect()
            ->route('admin.recurring-contributions.show', $recurringContribution)
            ->with('success', 'Recurring contribution updated successfully.');
    }

    public function destroy(RecurringContribution $recurringContribution)
    {
        $recurringContribution->cancel();

        return redirect()
            ->route('admin.recurring-contributions.index')
            ->with('success', 'Recurring contribution cancelled successfully.');
    }

    public function pause(RecurringContribution $recurringContribution)
    {
        $recurringContribution->pause();

        return redirect()
            ->route('admin.recurring-contributions.show', $recurringContribution)
            ->with('success', 'Recurring contribution paused successfully.');
    }

    public function resume(RecurringContribution $recurringContribution)
    {
        $recurringContribution->resume();

        return redirect()
            ->route('admin.recurring-contributions.show', $recurringContribution)
            ->with('success', 'Recurring contribution resumed successfully.');
    }

    public function getRecurringContributions(Request $request)
    {
        $query = RecurringContribution::with(['member', 'contributionType']);

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('member_id')) {
            $query->where('member_id', $request->member_id);
        }

        if ($request->has('type_id')) {
            $query->where('contribution_type_id', $request->type_id);
        }

        if ($request->has('frequency')) {
            $query->where('frequency', $request->frequency);
        }

        if ($request->has('date_range')) {
            $dates = explode(' - ', $request->date_range);
            $query->whereBetween('start_date', $dates);
        }

        $recurringContributions = $query->latest()->paginate(10);

        return RecurringContributionResource::collection($recurringContributions);
    }

    public function getRecurringContributionStats()
    {
        $stats = [
            'total' => RecurringContribution::count(),
            'active' => RecurringContribution::where('status', 'active')->count(),
            'paused' => RecurringContribution::where('status', 'paused')->count(),
            'cancelled' => RecurringContribution::where('status', 'cancelled')->count(),
            'by_frequency' => RecurringContribution::select('frequency')
                ->selectRaw('COUNT(*) as count')
                ->selectRaw('SUM(amount) as total_amount')
                ->groupBy('frequency')
                ->get(),
            'by_type' => RecurringContribution::select('contribution_type_id')
                ->selectRaw('COUNT(*) as count')
                ->selectRaw('SUM(amount) as total_amount')
                ->groupBy('contribution_type_id')
                ->get(),
            'monthly_trends' => RecurringContribution::selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month')
                ->selectRaw('COUNT(*) as count')
                ->selectRaw('SUM(amount) as total_amount')
                ->groupBy('month')
                ->orderBy('month')
                ->get()
        ];

        return response()->json($stats);
    }
} 