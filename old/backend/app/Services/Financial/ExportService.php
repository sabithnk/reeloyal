<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialInvoice;
use App\Models\FinancialPayment;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;

class ExportService
{
    public function exportTransactions(array $filters, $format = 'xlsx')
    {
        $query = FinancialTransaction::query()
            ->with(['account', 'category', 'created_by_user']);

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

        $transactions = $query->get();

        if ($format === 'xlsx') {
            return $this->exportToExcel($transactions, 'transactions');
        }

        return $this->exportToJson($transactions);
    }

    public function exportBudgets(array $filters, $format = 'xlsx')
    {
        $query = FinancialBudget::query()
            ->with(['items.category', 'created_by_user']);

        if (isset($filters['fiscal_year'])) {
            $query->where('fiscal_year', $filters['fiscal_year']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_budget', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $budgets = $query->get();

        if ($format === 'xlsx') {
            return $this->exportToExcel($budgets, 'budgets');
        }

        return $this->exportToJson($budgets);
    }

    public function exportInvoices(array $filters, $format = 'xlsx')
    {
        $query = FinancialInvoice::query()
            ->with(['items', 'created_by_user']);

        if (isset($filters['start_date'])) {
            $query->where('invoice_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('invoice_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_invoice', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $invoices = $query->get();

        if ($format === 'xlsx') {
            return $this->exportToExcel($invoices, 'invoices');
        }

        return $this->exportToJson($invoices);
    }

    public function exportPayments(array $filters, $format = 'xlsx')
    {
        $query = FinancialPayment::query()
            ->with(['account', 'created_by_user']);

        if (isset($filters['start_date'])) {
            $query->where('payment_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('payment_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company'])) {
            $query->where('is_company_payment', $filters['is_company']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $payments = $query->get();

        if ($format === 'xlsx') {
            return $this->exportToExcel($payments, 'payments');
        }

        return $this->exportToJson($payments);
    }

    protected function exportToExcel($data, $type)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers based on type
        switch ($type) {
            case 'transactions':
                $headers = [
                    'Transaction Number',
                    'Date',
                    'Type',
                    'Amount',
                    'Account',
                    'Category',
                    'Status',
                    'Description',
                    'Created By',
                    'Created At',
                ];
                break;
            case 'budgets':
                $headers = [
                    'Name',
                    'Fiscal Year',
                    'Total Amount',
                    'Actual Amount',
                    'Variance',
                    'Status',
                    'Created By',
                    'Created At',
                ];
                break;
            case 'invoices':
                $headers = [
                    'Invoice Number',
                    'Date',
                    'Due Date',
                    'Customer',
                    'Amount',
                    'Status',
                    'Created By',
                    'Created At',
                ];
                break;
            case 'payments':
                $headers = [
                    'Payment Number',
                    'Date',
                    'Amount',
                    'Method',
                    'Status',
                    'Created By',
                    'Created At',
                ];
                break;
            default:
                $headers = [];
        }

        // Set headers
        foreach ($headers as $key => $header) {
            $sheet->setCellValue(chr(65 + $key) . '1', $header);
        }

        // Set data
        $row = 2;
        foreach ($data as $item) {
            $col = 0;
            switch ($type) {
                case 'transactions':
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->transaction_number);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->transaction_date);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->type);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->account->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->category->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->status);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->description);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_by_user->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_at);
                    break;
                case 'budgets':
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->fiscal_year);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->total_amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->actual_amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->variance_amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->status);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_by_user->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_at);
                    break;
                case 'invoices':
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->invoice_number);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->invoice_date);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->due_date);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->customer_name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->total_amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->status);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_by_user->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_at);
                    break;
                case 'payments':
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->payment_number);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->payment_date);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->amount);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->payment_method);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->status);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_by_user->name);
                    $sheet->setCellValue(chr(65 + $col++) . $row, $item->created_at);
                    break;
            }
            $row++;
        }

        // Auto-size columns
        foreach (range('A', chr(64 + count($headers))) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Create writer
        $writer = new Xlsx($spreadsheet);

        // Generate filename
        $filename = $type . '_' . Carbon::now()->format('Y-m-d_His') . '.xlsx';
        $path = 'exports/' . $filename;

        // Save file
        Storage::put($path, '');
        $writer->save(storage_path('app/' . $path));

        return $path;
    }

    protected function exportToJson($data)
    {
        $filename = 'export_' . Carbon::now()->format('Y-m-d_His') . '.json';
        $path = 'exports/' . $filename;

        Storage::put($path, $data->toJson());

        return $path;
    }
} 