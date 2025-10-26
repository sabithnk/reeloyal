<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function getReports(Request $request)
    {
        $query = Report::with(['user', 'reportable'])
            ->latest();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $reports = $query->paginate(20);

        return response()->json($reports);
    }

    public function show(Report $report)
    {
        return view('admin.reports.show', compact('report'));
    }

    public function download(Report $report)
    {
        if (!$report->isCompleted()) {
            return redirect()->back()->with('error', 'Report is not ready for download.');
        }

        if (!Storage::exists($report->file_path)) {
            return redirect()->back()->with('error', 'Report file not found.');
        }

        return Storage::download(
            $report->file_path,
            $report->file_name,
            ['Content-Type' => $report->mime_type]
        );
    }

    public function destroy(Report $report)
    {
        if ($report->file_path && Storage::exists($report->file_path)) {
            Storage::delete($report->file_path);
        }

        $report->delete();

        return redirect()->route('admin.reports.index')
            ->with('success', 'Report deleted successfully.');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'type' => 'required|string',
            'name' => 'required|string',
            'description' => 'nullable|string',
            'parameters' => 'nullable|array'
        ]);

        $report = Report::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => $request->type,
            'name' => $request->name,
            'description' => $request->description,
            'parameters' => $request->parameters,
            'user_id' => auth()->id()
        ]);

        // Dispatch job to generate report
        \App\Jobs\GenerateReport::dispatch($report);

        return redirect()->route('admin.reports.show', $report)
            ->with('success', 'Report generation has been queued.');
    }
} 