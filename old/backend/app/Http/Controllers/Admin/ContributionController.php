<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Contribution;
use App\Models\ContributionType;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContributionController extends Controller
{
    public function index()
    {
        $contributionTypes = ContributionType::active()->get();
        $members = Member::with('user')->get();

        return view('admin.contributions.index', compact('contributionTypes', 'members'));
    }

    public function getContributions(Request $request)
    {
        $query = Contribution::with(['member', 'contributionType']);

        // Apply filters
        if ($request->filled('type')) {
            $query->ofType($request->type);
        }

        if ($request->filled('status')) {
            $query->ofStatus($request->status);
        }

        if ($request->filled('payment_method')) {
            $query->ofPaymentMethod($request->payment_method);
        }

        if ($request->filled(['start_date', 'end_date'])) {
            $query->betweenDates($request->start_date, $request->end_date);
        }

        if ($request->filled(['min_amount', 'max_amount'])) {
            $query->whereBetween('amount', [$request->min_amount, $request->max_amount]);
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $contributions = $query->latest()->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => $contributions
        ]);
    }

    public function getContributionStats()
    {
        $stats = [
            'total_contributions' => Contribution::count(),
            'total_amount' => Contribution::sum('amount'),
            'pending_contributions' => Contribution::where('status', 'pending')->count(),
            'completed_contributions' => Contribution::where('status', 'completed')->count(),
            'monthly_trends' => $this->getMonthlyTrends(),
            'type_distribution' => $this->getTypeDistribution()
        ];

        return response()->json([
            'status' => 'success',
            'data' => $stats
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'type' => 'required|exists:contribution_types,code',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,bank_transfer,credit_card,mobile_payment',
            'payment_reference' => 'nullable|string',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $contribution = Contribution::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Contribution added successfully',
            'data' => $contribution
        ]);
    }

    public function show(Contribution $contribution)
    {
        $contribution->load(['member', 'contributionType', 'receipt']);

        return response()->json([
            'status' => 'success',
            'data' => $contribution
        ]);
    }

    public function update(Request $request, Contribution $contribution)
    {
        $validated = $request->validate([
            'type' => 'required|exists:contribution_types,code',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,bank_transfer,credit_card,mobile_payment',
            'payment_reference' => 'nullable|string',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        $contribution->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Contribution updated successfully',
            'data' => $contribution
        ]);
    }

    public function destroy(Contribution $contribution)
    {
        $contribution->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Contribution deleted successfully'
        ]);
    }

    public function markAsCompleted(Contribution $contribution)
    {
        try {
            $contribution->markAsCompleted();

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution marked as completed',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function markAsFailed(Contribution $contribution)
    {
        try {
            $contribution->markAsFailed();

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution marked as failed',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function refund(Contribution $contribution)
    {
        try {
            $contribution->refund();

            return response()->json([
                'status' => 'success',
                'message' => 'Contribution refunded successfully',
                'data' => $contribution
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function uploadReceipt(Request $request, Contribution $contribution)
    {
        $request->validate([
            'receipt' => 'required|file|max:2048|mimes:jpeg,png,pdf'
        ]);

        if ($contribution->receipt) {
            $contribution->receipt->deleteFile();
            $contribution->receipt->delete();
        }

        $file = $request->file('receipt');
        $path = $file->store('contribution-receipts');

        $contribution->receipt()->create([
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Receipt uploaded successfully',
            'data' => $contribution->load('receipt')
        ]);
    }

    public function deleteReceipt(Contribution $contribution)
    {
        if ($contribution->receipt) {
            $contribution->receipt->deleteFile();
            $contribution->receipt->delete();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Receipt deleted successfully'
        ]);
    }

    public function export()
    {
        $contributions = Contribution::with(['member', 'contributionType'])
            ->get()
            ->map(function ($contribution) {
                return [
                    'ID' => $contribution->id,
                    'Member' => $contribution->member->full_name,
                    'Type' => $contribution->contributionType->name,
                    'Amount' => $contribution->amount,
                    'Payment Method' => $contribution->payment_method,
                    'Payment Reference' => $contribution->payment_reference,
                    'Payment Date' => $contribution->payment_date->format('Y-m-d'),
                    'Status' => $contribution->status,
                    'Notes' => $contribution->notes,
                    'Created At' => $contribution->created_at->format('Y-m-d H:i:s')
                ];
            });

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="contributions.csv"'
        ];

        $callback = function() use ($contributions) {
            $file = fopen('php://output', 'w');
            fputcsv($file, array_keys($contributions->first()));
            foreach ($contributions as $contribution) {
                fputcsv($file, $contribution);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function getMonthlyTrends()
    {
        $trends = Contribution::selectRaw('
                DATE_FORMAT(payment_date, "%Y-%m") as month,
                COUNT(*) as count,
                SUM(amount) as total_amount
            ')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $trends;
    }

    protected function getTypeDistribution()
    {
        $distribution = Contribution::selectRaw('
                type,
                COUNT(*) as count,
                SUM(amount) as total_amount
            ')
            ->groupBy('type')
            ->get();

        return $distribution;
    }
} 