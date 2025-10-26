<?php

namespace App\Services;

use App\Models\Member;
use App\Models\TaxReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDF;

class TaxReportService
{
    public function generateTaxReport(Member $member, int $taxYear)
    {
        return DB::transaction(function () use ($member, $taxYear) {
            // Get all contributions for the tax year
            $contributions = $member->contributions()
                ->whereYear('payment_date', $taxYear)
                ->where('status', 'completed')
                ->get();

            // Calculate totals
            $totalAmount = $contributions->sum('amount');
            $taxDeductibleAmount = $contributions->where('is_tax_deductible', true)->sum('amount');
            $totalContributions = $contributions->count();
            $taxDeductibleContributions = $contributions->where('is_tax_deductible', true)->count();

            // Prepare contribution details
            $contributionDetails = $contributions->map(function ($contribution) {
                return [
                    'id' => $contribution->id,
                    'type' => $contribution->type,
                    'amount' => $contribution->amount,
                    'payment_date' => $contribution->payment_date,
                    'is_tax_deductible' => $contribution->is_tax_deductible,
                    'tax_deduction_amount' => $contribution->tax_deduction_amount,
                    'description' => $contribution->description
                ];
            })->toArray();

            // Create tax report
            $taxReport = TaxReport::create([
                'member_id' => $member->id,
                'tax_year' => $taxYear,
                'total_amount' => $totalAmount,
                'tax_deductible_amount' => $taxDeductibleAmount,
                'total_contributions' => $totalContributions,
                'tax_deductible_contributions' => $taxDeductibleContributions,
                'contribution_details' => $contributionDetails,
                'status' => 'draft'
            ]);

            // Generate PDF
            $this->generatePDF($taxReport);

            return $taxReport;
        });
    }

    public function generatePDF(TaxReport $taxReport)
    {
        $pdf = PDF::loadView('admin.tax-reports.pdf', [
            'taxReport' => $taxReport,
            'member' => $taxReport->member,
            'contributionBreakdown' => $taxReport->contribution_breakdown,
            'monthlyBreakdown' => $taxReport->monthly_breakdown
        ]);

        $filename = "tax_report_{$taxReport->member_id}_{$taxReport->tax_year}.pdf";
        $path = "tax-reports/{$filename}";

        Storage::put($path, $pdf->output());

        $taxReport->update([
            'file_path' => $path,
            'status' => 'generated',
            'generated_at' => now(),
            'generated_by' => auth()->user()->name
        ]);
    }

    public function getTaxYearStats(int $taxYear)
    {
        return [
            'total_reports' => TaxReport::where('tax_year', $taxYear)->count(),
            'total_amount' => TaxReport::where('tax_year', $taxYear)->sum('total_amount'),
            'total_tax_deductible' => TaxReport::where('tax_year', $taxYear)->sum('tax_deductible_amount'),
            'total_contributions' => TaxReport::where('tax_year', $taxYear)->sum('total_contributions'),
            'total_tax_deductible_contributions' => TaxReport::where('tax_year', $taxYear)->sum('tax_deductible_contributions'),
            'by_status' => TaxReport::where('tax_year', $taxYear)
                ->select('status', DB::raw('COUNT(*) as count'))
                ->groupBy('status')
                ->get(),
            'monthly_trends' => TaxReport::where('tax_year', $taxYear)
                ->select(
                    DB::raw('DATE_FORMAT(generated_at, "%Y-%m") as month'),
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(total_amount) as total_amount'),
                    DB::raw('SUM(tax_deductible_amount) as tax_deductible_amount')
                )
                ->groupBy('month')
                ->orderBy('month')
                ->get()
        ];
    }

    public function getMemberTaxHistory(Member $member)
    {
        return TaxReport::where('member_id', $member->id)
            ->orderBy('tax_year', 'desc')
            ->get()
            ->map(function ($report) {
                return [
                    'tax_year' => $report->tax_year,
                    'total_amount' => $report->total_amount,
                    'tax_deductible_amount' => $report->tax_deductible_amount,
                    'total_contributions' => $report->total_contributions,
                    'status' => $report->status,
                    'generated_at' => $report->generated_at,
                    'downloaded_at' => $report->downloaded_at,
                    'download_url' => $report->download_url
                ];
            });
    }

    public function getTaxYearSummary(int $taxYear)
    {
        return DB::table('contributions')
            ->whereYear('payment_date', $taxYear)
            ->where('status', 'completed')
            ->select(
                DB::raw('COUNT(*) as total_contributions'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(CASE WHEN is_tax_deductible = 1 THEN amount ELSE 0 END) as tax_deductible_amount'),
                DB::raw('COUNT(CASE WHEN is_tax_deductible = 1 THEN 1 END) as tax_deductible_contributions')
            )
            ->first();
    }

    public function getTaxDeductibleContributions(int $taxYear)
    {
        return DB::table('contributions')
            ->whereYear('payment_date', $taxYear)
            ->where('status', 'completed')
            ->where('is_tax_deductible', true)
            ->select(
                'member_id',
                DB::raw('COUNT(*) as contribution_count'),
                DB::raw('SUM(amount) as total_amount'),
                DB::raw('SUM(tax_deduction_amount) as tax_deduction_amount')
            )
            ->groupBy('member_id')
            ->get();
    }
} 