<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialCategory;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReportGeneratorService
{
    protected $currencyService;
    protected $taxService;

    public function __construct(CurrencyService $currencyService, TaxService $taxService)
    {
        $this->currencyService = $currencyService;
        $this->taxService = $taxService;
    }

    public function generateIncomeStatement(array $filters)
    {
        $query = FinancialTransaction::query()
            ->whereIn('type', ['income', 'expense'])
            ->where('status', 'reconciled');

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_transaction', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $transactions = $query->with(['category'])->get();

        $income = $transactions->where('type', 'income')
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'category' => $group->first()->category->name,
                    'amount' => $group->sum('amount'),
                ];
            });

        $expenses = $transactions->where('type', 'expense')
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'category' => $group->first()->category->name,
                    'amount' => $group->sum('amount'),
                ];
            });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set title
        $sheet->setCellValue('A1', 'Income Statement');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set period
        $sheet->setCellValue('A2', 'Period: ' . Carbon::parse($filters['start_date'])->format('M d, Y') . ' to ' . Carbon::parse($filters['end_date'])->format('M d, Y'));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set headers
        $sheet->setCellValue('A4', 'Category');
        $sheet->setCellValue('B4', 'Amount');
        $sheet->getStyle('A4:B4')->getFont()->setBold(true);

        // Add income
        $row = 5;
        $sheet->setCellValue('A' . $row, 'Income');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($income as $item) {
            $sheet->setCellValue('A' . $row, $item['category']);
            $sheet->setCellValue('B' . $row, $item['amount']);
            $row++;
        }

        $totalIncome = $income->sum('amount');
        $sheet->setCellValue('A' . $row, 'Total Income');
        $sheet->setCellValue('B' . $row, $totalIncome);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add expenses
        $sheet->setCellValue('A' . $row, 'Expenses');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($expenses as $item) {
            $sheet->setCellValue('A' . $row, $item['category']);
            $sheet->setCellValue('B' . $row, $item['amount']);
            $row++;
        }

        $totalExpenses = $expenses->sum('amount');
        $sheet->setCellValue('A' . $row, 'Total Expenses');
        $sheet->setCellValue('B' . $row, $totalExpenses);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add net income
        $netIncome = $totalIncome - $totalExpenses;
        $sheet->setCellValue('A' . $row, 'Net Income');
        $sheet->setCellValue('B' . $row, $netIncome);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);

        // Format cells
        $sheet->getStyle('B5:B' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        // Add borders
        $sheet->getStyle('A4:B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    public function generateBalanceSheet(array $filters)
    {
        $query = FinancialAccount::query();

        if (isset($filters['is_company'])) {
            $query->where('is_company_account', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $accounts = $query->get();

        $assets = $accounts->whereIn('account_type', ['bank', 'cash', 'investment'])
            ->groupBy('account_type')
            ->map(function ($group) {
                return [
                    'type' => $group->first()->account_type,
                    'accounts' => $group->map(function ($account) {
                        return [
                            'name' => $account->name,
                            'balance' => $account->balance,
                        ];
                    }),
                    'total' => $group->sum('balance'),
                ];
            });

        $liabilities = $accounts->where('account_type', 'credit')
            ->map(function ($account) {
                return [
                    'name' => $account->name,
                    'balance' => $account->balance,
                ];
            });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set title
        $sheet->setCellValue('A1', 'Balance Sheet');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set date
        $sheet->setCellValue('A2', 'As of ' . Carbon::now()->format('M d, Y'));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Add assets
        $row = 4;
        $sheet->setCellValue('A' . $row, 'Assets');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($assets as $type) {
            $sheet->setCellValue('A' . $row, ucfirst($type['type']));
            $sheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;

            foreach ($type['accounts'] as $account) {
                $sheet->setCellValue('A' . $row, $account['name']);
                $sheet->setCellValue('B' . $row, $account['balance']);
                $row++;
            }

            $sheet->setCellValue('A' . $row, 'Total ' . ucfirst($type['type']));
            $sheet->setCellValue('B' . $row, $type['total']);
            $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
            $row += 2;
        }

        $totalAssets = $assets->sum('total');
        $sheet->setCellValue('A' . $row, 'Total Assets');
        $sheet->setCellValue('B' . $row, $totalAssets);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add liabilities
        $sheet->setCellValue('A' . $row, 'Liabilities');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($liabilities as $liability) {
            $sheet->setCellValue('A' . $row, $liability['name']);
            $sheet->setCellValue('B' . $row, $liability['balance']);
            $row++;
        }

        $totalLiabilities = $liabilities->sum('balance');
        $sheet->setCellValue('A' . $row, 'Total Liabilities');
        $sheet->setCellValue('B' . $row, $totalLiabilities);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add equity
        $equity = $totalAssets - $totalLiabilities;
        $sheet->setCellValue('A' . $row, 'Equity');
        $sheet->setCellValue('B' . $row, $equity);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);

        // Format cells
        $sheet->getStyle('B5:B' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        // Add borders
        $sheet->getStyle('A4:B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    public function generateCashFlowStatement(array $filters)
    {
        $query = FinancialTransaction::query()
            ->where('status', 'reconciled');

        if (isset($filters['start_date'])) {
            $query->where('transaction_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('transaction_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_transaction', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $transactions = $query->with(['category'])->get();

        $operating = $transactions->whereIn('type', ['income', 'expense'])
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'category' => $group->first()->category->name,
                    'amount' => $group->sum('amount'),
                ];
            });

        $investing = $transactions->where('type', 'transfer')
            ->groupBy('category_id')
            ->map(function ($group) {
                return [
                    'category' => $group->first()->category->name,
                    'amount' => $group->sum('amount'),
                ];
            });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set title
        $sheet->setCellValue('A1', 'Cash Flow Statement');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set period
        $sheet->setCellValue('A2', 'Period: ' . Carbon::parse($filters['start_date'])->format('M d, Y') . ' to ' . Carbon::parse($filters['end_date'])->format('M d, Y'));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set headers
        $sheet->setCellValue('A4', 'Category');
        $sheet->setCellValue('B4', 'Amount');
        $sheet->getStyle('A4:B4')->getFont()->setBold(true);

        // Add operating activities
        $row = 5;
        $sheet->setCellValue('A' . $row, 'Operating Activities');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($operating as $item) {
            $sheet->setCellValue('A' . $row, $item['category']);
            $sheet->setCellValue('B' . $row, $item['amount']);
            $row++;
        }

        $totalOperating = $operating->sum('amount');
        $sheet->setCellValue('A' . $row, 'Net Cash from Operating Activities');
        $sheet->setCellValue('B' . $row, $totalOperating);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add investing activities
        $sheet->setCellValue('A' . $row, 'Investing Activities');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        foreach ($investing as $item) {
            $sheet->setCellValue('A' . $row, $item['category']);
            $sheet->setCellValue('B' . $row, $item['amount']);
            $row++;
        }

        $totalInvesting = $investing->sum('amount');
        $sheet->setCellValue('A' . $row, 'Net Cash from Investing Activities');
        $sheet->setCellValue('B' . $row, $totalInvesting);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $row += 2;

        // Add net cash flow
        $netCashFlow = $totalOperating + $totalInvesting;
        $sheet->setCellValue('A' . $row, 'Net Cash Flow');
        $sheet->setCellValue('B' . $row, $netCashFlow);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);

        // Format cells
        $sheet->getStyle('B5:B' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);

        // Add borders
        $sheet->getStyle('A4:B' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    public function saveReport($spreadsheet, $filename)
    {
        $writer = new Xlsx($spreadsheet);
        $path = storage_path('app/reports/' . $filename);
        $writer->save($path);
        return $path;
    }
} 