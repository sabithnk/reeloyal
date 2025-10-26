<?php

namespace App\Services\Financial;

use App\Models\FinancialPayment;
use App\Models\FinancialTransaction;
use App\Models\FinancialAccount;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PaymentService
{
    protected $currencyService;
    protected $auditService;

    public function __construct(CurrencyService $currencyService, AuditService $auditService)
    {
        $this->currencyService = $currencyService;
        $this->auditService = $auditService;
    }

    public function processPayment(array $data)
    {
        return DB::transaction(function () use ($data) {
            $payment = FinancialPayment::create([
                'payment_number' => $this->generatePaymentNumber(),
                'account_id' => $data['account_id'],
                'amount' => $data['amount'],
                'currency' => $data['currency'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
                'description' => $data['description'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'is_company_payment' => $data['is_company_payment'],
                'company_id' => $data['company_id'] ?? null,
                'chapter_id' => $data['chapter_id'] ?? null,
            ]);

            $this->auditService->logPayment('created', $payment);

            return $payment;
        });
    }

    public function approvePayment(FinancialPayment $payment)
    {
        if ($payment->status !== 'pending') {
            throw new \Exception('Only pending payments can be approved.');
        }

        return DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'approved',
                'approved_at' => Carbon::now(),
                'approved_by' => auth()->id(),
            ]);

            // Create transaction record
            $transaction = FinancialTransaction::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'account_id' => $payment->account_id,
                'type' => 'expense',
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'transaction_date' => $payment->payment_date,
                'description' => $payment->description,
                'reference_number' => $payment->reference_number,
                'status' => 'reconciled',
                'is_company_transaction' => $payment->is_company_payment,
                'company_id' => $payment->company_id,
                'chapter_id' => $payment->chapter_id,
            ]);

            $this->auditService->logPayment('approved', $payment);
            $this->auditService->logTransaction('created', $transaction);

            return $payment;
        });
    }

    public function rejectPayment(FinancialPayment $payment, $reason)
    {
        if ($payment->status !== 'pending') {
            throw new \Exception('Only pending payments can be rejected.');
        }

        $payment->update([
            'status' => 'rejected',
            'rejected_at' => Carbon::now(),
            'rejected_by' => auth()->id(),
            'rejection_reason' => $reason,
        ]);

        $this->auditService->logPayment('rejected', $payment);

        return $payment;
    }

    public function cancelPayment(FinancialPayment $payment, $reason)
    {
        if (!in_array($payment->status, ['pending', 'approved'])) {
            throw new \Exception('Only pending or approved payments can be cancelled.');
        }

        return DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'status' => 'cancelled',
                'cancelled_at' => Carbon::now(),
                'cancelled_by' => auth()->id(),
                'cancellation_reason' => $reason,
            ]);

            if ($payment->status === 'approved') {
                // Reverse the transaction
                $transaction = FinancialTransaction::where('reference_number', $payment->reference_number)
                    ->where('type', 'expense')
                    ->first();

                if ($transaction) {
                    $transaction->update(['status' => 'cancelled']);
                    $this->auditService->logTransaction('cancelled', $transaction);
                }
            }

            $this->auditService->logPayment('cancelled', $payment);

            return $payment;
        });
    }

    public function getPaymentSummary(array $filters)
    {
        $query = FinancialPayment::query();

        if (isset($filters['start_date'])) {
            $query->where('payment_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('payment_date', '<=', $filters['end_date']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['is_company_payment'])) {
            $query->where('is_company_payment', $filters['is_company_payment']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        $payments = $query->get();

        return [
            'total_payments' => $payments->count(),
            'total_amount' => $payments->sum('amount'),
            'by_status' => $payments->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                    ];
                }),
            'by_payment_method' => $payments->groupBy('payment_method')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                    ];
                }),
            'by_currency' => $payments->groupBy('currency')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                    ];
                }),
        ];
    }

    public function getPaymentMethods()
    {
        return [
            'bank_transfer' => 'Bank Transfer',
            'credit_card' => 'Credit Card',
            'debit_card' => 'Debit Card',
            'cash' => 'Cash',
            'check' => 'Check',
            'paypal' => 'PayPal',
            'other' => 'Other',
        ];
    }

    protected function generatePaymentNumber()
    {
        $prefix = 'PAY';
        $date = Carbon::now()->format('Ymd');
        $sequence = str_pad(
            FinancialPayment::where('payment_number', 'like', "{$prefix}{$date}%")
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