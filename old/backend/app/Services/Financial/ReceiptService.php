<?php

namespace App\Services\Financial;

use App\Models\FinancialReceipt;
use App\Models\FinancialTransaction;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReceiptService
{
    protected $currencyService;
    protected $auditService;

    public function __construct(CurrencyService $currencyService, AuditService $auditService)
    {
        $this->currencyService = $currencyService;
        $this->auditService = $auditService;
    }

    public function generateReceipt(FinancialTransaction $transaction)
    {
        if ($transaction->type !== 'income') {
            throw new \Exception('Receipts can only be generated for income transactions.');
        }

        return DB::transaction(function () use ($transaction) {
            $receipt = FinancialReceipt::create([
                'receipt_number' => $this->generateReceiptNumber(),
                'transaction_id' => $transaction->id,
                'account_id' => $transaction->account_id,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'receipt_date' => $transaction->transaction_date,
                'payer_name' => $transaction->payer_name,
                'payer_email' => $transaction->payer_email,
                'description' => $transaction->description,
                'reference_number' => $transaction->reference_number,
                'is_company_receipt' => $transaction->is_company_transaction,
                'company_id' => $transaction->company_id,
                'chapter_id' => $transaction->chapter_id,
            ]);

            $this->auditService->logReceipt('created', $receipt);

            return $receipt;
        });
    }

    public function getReceipt($receiptNumber)
    {
        $receipt = FinancialReceipt::where('receipt_number', $receiptNumber)
            ->with(['transaction', 'account'])
            ->first();

        if (!$receipt) {
            throw new \Exception('Receipt not found.');
        }

        return $receipt;
    }

    public function getReceipts(array $filters)
    {
        $query = FinancialReceipt::query()
            ->with(['transaction', 'account']);

        if (isset($filters['start_date'])) {
            $query->where('receipt_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('receipt_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company_receipt'])) {
            $query->where('is_company_receipt', $filters['is_company_receipt']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->orderBy('receipt_date', 'desc')->paginate(20);
    }

    public function getReceiptSummary(array $filters)
    {
        $query = FinancialReceipt::query();

        if (isset($filters['start_date'])) {
            $query->where('receipt_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('receipt_date', '<=', $filters['end_date']);
        }

        if (isset($filters['is_company_receipt'])) {
            $query->where('is_company_receipt', $filters['is_company_receipt']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $receipts = $query->get();

        return [
            'total_receipts' => $receipts->count(),
            'total_amount' => $receipts->sum('amount'),
            'by_currency' => $receipts->groupBy('currency')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                    ];
                }),
            'by_period' => $receipts->groupBy(function ($receipt) {
                return Carbon::parse($receipt->receipt_date)->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'amount' => $group->sum('amount'),
                ];
            }),
        ];
    }

    public function formatReceiptNumber($receipt)
    {
        return sprintf(
            '%s-%s-%s',
            $receipt->is_company_receipt ? 'C' : 'P',
            $receipt->receipt_number,
            Carbon::parse($receipt->receipt_date)->format('Y')
        );
    }

    protected function generateReceiptNumber()
    {
        $prefix = 'RCP';
        $date = Carbon::now()->format('Ymd');
        $sequence = str_pad(
            FinancialReceipt::where('receipt_number', 'like', "{$prefix}{$date}%")
                ->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        return "{$prefix}{$date}{$sequence}";
    }
} 