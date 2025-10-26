<?php

namespace App\Exports;

use App\Models\Contribution;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ContributionsExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $query;

    public function __construct($query = null)
    {
        $this->query = $query ?? Contribution::query();
    }

    public function collection()
    {
        return $this->query->with(['member', 'contributionType', 'receipt'])->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Member Name',
            'Type',
            'Amount',
            'Payment Method',
            'Payment Date',
            'Status',
            'Transaction ID',
            'Description',
            'Notes',
            'Is Recurring',
            'Recurring Frequency',
            'Recurring End Date',
            'Is Tax Deductible',
            'Tax Deduction Amount',
            'Is Anonymous',
            'Is Public',
            'Receipt File',
            'Created At',
            'Updated At'
        ];
    }

    public function map($contribution): array
    {
        return [
            $contribution->id,
            $contribution->member_name,
            $contribution->type_label,
            number_format($contribution->amount, 2),
            $contribution->payment_method_label,
            $contribution->formatted_payment_date,
            $contribution->status_label,
            $contribution->transaction_id,
            $contribution->description,
            $contribution->notes,
            $contribution->is_recurring ? 'Yes' : 'No',
            $contribution->recurring_frequency_label,
            $contribution->recurring_end_date ? $contribution->formatted_recurring_end_date : '',
            $contribution->is_tax_deductible ? 'Yes' : 'No',
            $contribution->tax_deduction_amount ? number_format($contribution->tax_deduction_amount, 2) : '',
            $contribution->is_anonymous ? 'Yes' : 'No',
            $contribution->is_public ? 'Yes' : 'No',
            $contribution->hasReceipt() ? $contribution->receipt->file_name : '',
            $contribution->formatted_created_at,
            $contribution->formatted_updated_at
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
            'A:T' => ['alignment' => ['horizontal' => 'left']],
            'C' => ['alignment' => ['horizontal' => 'right']],
            'F' => ['alignment' => ['horizontal' => 'center']],
            'G' => ['alignment' => ['horizontal' => 'center']],
            'K' => ['alignment' => ['horizontal' => 'center']],
            'N' => ['alignment' => ['horizontal' => 'center']],
            'O' => ['alignment' => ['horizontal' => 'right']],
            'P' => ['alignment' => ['horizontal' => 'center']],
            'Q' => ['alignment' => ['horizontal' => 'center']],
            'S' => ['alignment' => ['horizontal' => 'center']],
            'T' => ['alignment' => ['horizontal' => 'center']],
        ];
    }
} 