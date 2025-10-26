<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Chapter;
use App\Services\ContributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContributionController extends Controller
{
    protected $contributionService;

    public function __construct(ContributionService $contributionService)
    {
        $this->contributionService = $contributionService;
    }

    public function index(Request $request)
    {
        $query = Contribution::query()
            ->where('chapter_id', $request->user()->chapter_id)
            ->with(['member', 'creator', 'updater']);

        // Apply filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('member', function ($q) use ($request) {
                    $q->where('first_name', 'like', "%{$request->search}%")
                        ->orWhere('last_name', 'like', "%{$request->search}%")
                        ->orWhere('email', 'like', "%{$request->search}%");
                })
                ->orWhere('payment_reference', 'like', "%{$request->search}%")
                ->orWhere('notes', 'like', "%{$request->search}%");
            });
        }

        // Apply sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $contributions = $query->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|exists:members,id',
            'type' => 'required|in:membership,event,donation,sponsorship,other',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,bank_transfer,credit_card,check,other',
            'payment_reference' => 'nullable|string|max:255',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $contribution = $this->contributionService->create(array_merge(
                $request->all(),
                ['chapter_id' => $request->user()->chapter_id]
            ));

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution created successfully',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create contribution',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(Contribution $contribution)
    {
        $contribution->load(['member', 'creator', 'updater']);

        return response()->json([
            'status' => 'success',
            'data' => $contribution
        ]);
    }

    public function update(Request $request, Contribution $contribution)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|exists:members,id',
            'type' => 'required|in:membership,event,donation,sponsorship,other',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,bank_transfer,credit_card,check,other',
            'payment_reference' => 'nullable|string|max:255',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $contribution = $this->contributionService->update($contribution, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution updated successfully',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update contribution',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Contribution $contribution)
    {
        try {
            $this->contributionService->delete($contribution);

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete contribution',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markAsCompleted(Contribution $contribution)
    {
        try {
            $contribution = $this->contributionService->markAsCompleted($contribution);

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution marked as completed',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark contribution as completed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function markAsFailed(Contribution $contribution)
    {
        try {
            $contribution = $this->contributionService->markAsFailed($contribution);

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution marked as failed',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark contribution as failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function refund(Contribution $contribution)
    {
        try {
            $contribution = $this->contributionService->refund($contribution);

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution refunded successfully',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to refund contribution',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getPendingContributions(Request $request)
    {
        $contributions = $this->contributionService->getPendingContributions($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getCompletedContributions(Request $request)
    {
        $contributions = $this->contributionService->getCompletedContributions($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getFailedContributions(Request $request)
    {
        $contributions = $this->contributionService->getFailedContributions($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getRefundedContributions(Request $request)
    {
        $contributions = $this->contributionService->getRefundedContributions($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getContributionStats(Request $request)
    {
        $stats = $this->contributionService->getContributionStats($request->user()->chapter);

        return response()->json([
            'status' => 'success',
            'data' => $stats
        ]);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:3'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $contributions = $this->contributionService->searchContributions(
            $request->user()->chapter,
            $request->query
        );

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getContributionTypes()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->contributionService->getContributionTypes()
        ]);
    }

    public function getPaymentMethods()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->contributionService->getPaymentMethods()
        ]);
    }

    public function getContributionStatuses()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->contributionService->getContributionStatuses()
        ]);
    }
} 