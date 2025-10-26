<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaxReportResource;
use App\Models\Member;
use App\Models\TaxReport;
use App\Services\TaxReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaxReportController extends Controller
{
    protected $taxReportService;

    public function __construct(TaxReportService $taxReportService)
    {
        $this->taxReportService = $taxReportService;
    }

    public function index()
    {
        $taxYears = TaxReport::select('tax_year')
            ->distinct()
            ->orderBy('tax_year', 'desc')
            ->pluck('tax_year');

        $currentYear = request('year', date('Y'));
        $stats = $this->taxReportService->getTaxYearStats($currentYear);

        return view('admin.tax-reports.index', [
            'taxYears' => $taxYears,
            'currentYear' => $currentYear,
            'stats' => $stats
        ]);
    }

    public function generate(Member $member)
    {
        $taxYear = request('tax_year', date('Y'));
        
        $taxReport = $this->taxReportService->generateTaxReport($member, $taxYear);

        return redirect()
            ->route('admin.tax-reports.show', $taxReport)
            ->with('success', 'Tax report generated successfully.');
    }

    public function show(TaxReport $taxReport)
    {
        $taxReport->load('member');
        
        return view('admin.tax-reports.show', [
            'taxReport' => $taxReport,
            'contributionBreakdown' => $taxReport->contribution_breakdown,
            'monthlyBreakdown' => $taxReport->monthly_breakdown
        ]);
    }

    public function download(TaxReport $taxReport)
    {
        if (!$taxReport->file_path || !Storage::exists($taxReport->file_path)) {
            return back()->with('error', 'Tax report file not found.');
        }

        $taxReport->markAsDownloaded();

        return Storage::download(
            $taxReport->file_path,
            "tax_report_{$taxReport->member->name}_{$taxReport->tax_year}.pdf"
        );
    }

    public function getTaxReports(Request $request)
    {
        $query = TaxReport::with('member');

        if ($request->has('tax_year')) {
            $query->where('tax_year', $request->tax_year);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('member_id')) {
            $query->where('member_id', $request->member_id);
        }

        $taxReports = $query->latest()->paginate(10);

        return TaxReportResource::collection($taxReports);
    }

    public function getTaxYearSummary(Request $request)
    {
        $taxYear = $request->input('tax_year', date('Y'));
        $summary = $this->taxReportService->getTaxYearSummary($taxYear);

        return response()->json($summary);
    }

    public function getTaxDeductibleContributions(Request $request)
    {
        $taxYear = $request->input('tax_year', date('Y'));
        $contributions = $this->taxReportService->getTaxDeductibleContributions($taxYear);

        return response()->json($contributions);
    }

    public function getMemberTaxHistory(Member $member)
    {
        $history = $this->taxReportService->getMemberTaxHistory($member);

        return response()->json($history);
    }

    public function exportTaxYear(Request $request)
    {
        $taxYear = $request->input('tax_year', date('Y'));
        $summary = $this->taxReportService->getTaxYearSummary($taxYear);
        $contributions = $this->taxReportService->getTaxDeductibleContributions($taxYear);

        $filename = "tax_year_{$taxYear}_summary.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ];

        $callback = function() use ($summary, $contributions) {
            $file = fopen('php://output', 'w');

            // Write summary
            fputcsv($file, ['Tax Year Summary']);
            fputcsv($file, ['Total Contributions', $summary->total_contributions]);
            fputcsv($file, ['Total Amount', $summary->total_amount]);
            fputcsv($file, ['Tax Deductible Amount', $summary->tax_deductible_amount]);
            fputcsv($file, ['Tax Deductible Contributions', $summary->tax_deductible_contributions]);
            fputcsv($file, []);

            // Write contributions
            fputcsv($file, ['Member Tax Deductible Contributions']);
            fputcsv($file, ['Member ID', 'Contribution Count', 'Total Amount', 'Tax Deduction Amount']);

            foreach ($contributions as $contribution) {
                fputcsv($file, [
                    $contribution->member_id,
                    $contribution->contribution_count,
                    $contribution->total_amount,
                    $contribution->tax_deduction_amount
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
} 