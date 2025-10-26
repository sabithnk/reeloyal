<?php

namespace App\Services\Financial;

use App\Models\FinancialInvoice;
use App\Models\FinancialInvoiceItem;
use App\Models\FinancialTransaction;
use App\Models\FinancialTaxRate;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InvoiceService
{
    protected $taxService;
    protected $currencyService;

    public function __construct(TaxService $taxService, CurrencyService $currencyService)
    {
        $this->taxService = $taxService;
        $this->currencyService = $currencyService;
    }

    public function createInvoice(array $data)
    {
        return DB::transaction(function () use ($data) {
            $invoice = FinancialInvoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_address' => $data['customer_address'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'subtotal' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'currency' => $data['currency'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'is_company_invoice' => $data['is_company_invoice'],
                'company_id' => $data['company_id'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
            ]);

            $subtotal = 0;
            $taxAmount = 0;

            foreach ($data['items'] as $item) {
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $subtotal += $itemSubtotal;

                $taxRate = $this->taxService->getApplicableTaxRate(
                    (object) [
                        'transaction_date' => $invoice->invoice_date,
                        'is_company_transaction' => $invoice->is_company_invoice,
                        'company_id' => $invoice->company_id,
                        'chapter_id' => $invoice->chapter_id,
                    ],
                    $item['tax_category_id'] ?? null
                );

                $itemTaxAmount = $taxRate ? ($itemSubtotal * ($taxRate->rate / 100)) : 0;
                $taxAmount += $itemTaxAmount;

                FinancialInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $taxRate ? $taxRate->rate : 0,
                    'tax_amount' => $itemTaxAmount,
                    'subtotal' => $itemSubtotal,
                    'total' => $itemSubtotal + $itemTaxAmount,
                ]);
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount,
            ]);

            return $invoice->load('items');
        });
    }

    public function updateInvoice(FinancialInvoice $invoice, array $data)
    {
        if ($invoice->status !== 'draft') {
            throw new \Exception('Only draft invoices can be updated.');
        }

        return DB::transaction(function () use ($invoice, $data) {
            $invoice->update([
                'customer_name' => $data['customer_name'] ?? $invoice->customer_name,
                'customer_email' => $data['customer_email'] ?? $invoice->customer_email,
                'customer_address' => $data['customer_address'] ?? $invoice->customer_address,
                'invoice_date' => $data['invoice_date'] ?? $invoice->invoice_date,
                'due_date' => $data['due_date'] ?? $invoice->due_date,
                'notes' => $data['notes'] ?? $invoice->notes,
            ]);

            if (isset($data['items'])) {
                $invoice->items()->delete();
                $subtotal = 0;
                $taxAmount = 0;

                foreach ($data['items'] as $item) {
                    $itemSubtotal = $item['quantity'] * $item['unit_price'];
                    $subtotal += $itemSubtotal;

                    $taxRate = $this->taxService->getApplicableTaxRate(
                        (object) [
                            'transaction_date' => $invoice->invoice_date,
                            'is_company_transaction' => $invoice->is_company_invoice,
                            'company_id' => $invoice->company_id,
                            'chapter_id' => $invoice->chapter_id,
                        ],
                        $item['tax_category_id'] ?? null
                    );

                    $itemTaxAmount = $taxRate ? ($itemSubtotal * ($taxRate->rate / 100)) : 0;
                    $taxAmount += $itemTaxAmount;

                    FinancialInvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'description' => $item['description'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax_rate' => $taxRate ? $taxRate->rate : 0,
                        'tax_amount' => $itemTaxAmount,
                        'subtotal' => $itemSubtotal,
                        'total' => $itemSubtotal + $itemTaxAmount,
                    ]);
                }

                $invoice->update([
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $subtotal + $taxAmount,
                ]);
            }

            return $invoice->load('items');
        });
    }

    public function sendInvoice(FinancialInvoice $invoice)
    {
        if ($invoice->status !== 'draft') {
            throw new \Exception('Only draft invoices can be sent.');
        }

        // TODO: Implement email sending logic here

        $invoice->update([
            'status' => 'sent',
            'sent_at' => Carbon::now(),
        ]);

        return $invoice;
    }

    public function markAsPaid(FinancialInvoice $invoice)
    {
        if ($invoice->status !== 'sent') {
            throw new \Exception('Only sent invoices can be marked as paid.');
        }

        return DB::transaction(function () use ($invoice) {
            $invoice->update([
                'status' => 'paid',
                'paid_at' => Carbon::now(),
            ]);

            // Create transaction record
            FinancialTransaction::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'account_id' => $invoice->account_id,
                'category_id' => $invoice->category_id,
                'type' => 'income',
                'amount' => $invoice->total_amount,
                'currency' => $invoice->currency,
                'transaction_date' => Carbon::now(),
                'description' => "Payment for invoice {$invoice->invoice_number}",
                'reference_number' => $invoice->invoice_number,
                'status' => 'reconciled',
                'is_company_transaction' => $invoice->is_company_invoice,
                'company_id' => $invoice->company_id,
                'chapter_id' => $invoice->chapter_id,
            ]);

            return $invoice;
        });
    }

    public function cancelInvoice(FinancialInvoice $invoice)
    {
        if (!in_array($invoice->status, ['draft', 'sent'])) {
            throw new \Exception('Only draft or sent invoices can be cancelled.');
        }

        $invoice->update([
            'status' => 'cancelled',
            'cancelled_at' => Carbon::now(),
        ]);

        return $invoice;
    }

    public function getInvoiceSummary(array $filters)
    {
        $query = FinancialInvoice::query();

        if (isset($filters['start_date'])) {
            $query->where('invoice_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('invoice_date', '<=', $filters['end_date']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['is_company_invoice'])) {
            $query->where('is_company_invoice', $filters['is_company_invoice']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $invoices = $query->get();

        return [
            'total_invoices' => $invoices->count(),
            'total_amount' => $invoices->sum('total_amount'),
            'by_status' => $invoices->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('total_amount'),
                    ];
                }),
            'by_currency' => $invoices->groupBy('currency')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('total_amount'),
                    ];
                }),
        ];
    }

    protected function generateInvoiceNumber()
    {
        $prefix = 'INV';
        $date = Carbon::now()->format('Ymd');
        $sequence = str_pad(
            FinancialInvoice::where('invoice_number', 'like', "{$prefix}{$date}%")
                ->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        return "{$prefix}{$date}{$sequence}";
    }

    protected function generateTransactionNumber()
    {
        $prefix = 'TRX';
        $date = Carbon::now()->format('Ymd');
        $sequence = str_pad(
            FinancialTransaction::where('transaction_number', 'like', "{$prefix}{$date}%")
                ->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        return "{$prefix}{$date}{$sequence}";
    }
} 