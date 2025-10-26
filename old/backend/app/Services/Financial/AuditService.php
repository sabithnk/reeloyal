<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialInvoice;
use App\Models\FinancialPayment;
use App\Models\FinancialAuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public function logTransaction($action, $transaction, $details = null)
    {
        return FinancialAuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'transaction',
            'entity_id' => $transaction->id,
            'details' => $details ?? $this->getTransactionDetails($transaction),
            'is_company_audit' => $transaction->is_company_transaction,
            'company_id' => $transaction->company_id,
            'chapter_id' => $transaction->chapter_id,
        ]);
    }

    public function logBudget($action, $budget, $details = null)
    {
        return FinancialAuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'budget',
            'entity_id' => $budget->id,
            'details' => $details ?? $this->getBudgetDetails($budget),
            'is_company_audit' => $budget->is_company_budget,
            'company_id' => $budget->company_id,
            'chapter_id' => $budget->chapter_id,
        ]);
    }

    public function logInvoice($action, $invoice, $details = null)
    {
        return FinancialAuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'invoice',
            'entity_id' => $invoice->id,
            'details' => $details ?? $this->getInvoiceDetails($invoice),
            'is_company_audit' => $invoice->is_company_invoice,
            'company_id' => $invoice->company_id,
            'chapter_id' => $invoice->chapter_id,
        ]);
    }

    public function logPayment($action, $payment, $details = null)
    {
        return FinancialAuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'payment',
            'entity_id' => $payment->id,
            'details' => $details ?? $this->getPaymentDetails($payment),
            'is_company_audit' => $payment->is_company_payment,
            'company_id' => $payment->company_id,
            'chapter_id' => $payment->chapter_id,
        ]);
    }

    public function logAccount($action, $account, $details = null)
    {
        return FinancialAuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'account',
            'entity_id' => $account->id,
            'details' => $details ?? $this->getAccountDetails($account),
            'is_company_audit' => $account->is_company_account,
            'company_id' => $account->company_id,
            'chapter_id' => $account->chapter_id,
        ]);
    }

    public function getAuditLogs(array $filters = [])
    {
        $query = FinancialAuditLog::query()
            ->with(['user']);

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        if (isset($filters['entity_type'])) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (isset($filters['is_company_audit'])) {
            $query->where('is_company_audit', $filters['is_company_audit']);
        }

        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['chapter_id'])) {
            $query->where('chapter_id', $filters['chapter_id']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(20);
    }

    protected function getTransactionDetails(FinancialTransaction $transaction)
    {
        return [
            'transaction_number' => $transaction->transaction_number,
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'account' => $transaction->account->name,
            'category' => $transaction->category->name,
            'status' => $transaction->status,
            'transaction_date' => $transaction->transaction_date,
        ];
    }

    protected function getBudgetDetails(FinancialBudget $budget)
    {
        return [
            'name' => $budget->name,
            'fiscal_year' => $budget->fiscal_year,
            'total_amount' => $budget->total_amount,
            'actual_amount' => $budget->actual_amount,
            'variance_amount' => $budget->variance_amount,
            'status' => $budget->status,
        ];
    }

    protected function getInvoiceDetails(FinancialInvoice $invoice)
    {
        return [
            'invoice_number' => $invoice->invoice_number,
            'customer_name' => $invoice->customer_name,
            'total_amount' => $invoice->total_amount,
            'status' => $invoice->status,
            'invoice_date' => $invoice->invoice_date,
            'due_date' => $invoice->due_date,
        ];
    }

    protected function getPaymentDetails(FinancialPayment $payment)
    {
        return [
            'payment_number' => $payment->payment_number,
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'payment_date' => $payment->payment_date,
        ];
    }

    protected function getAccountDetails(FinancialAccount $account)
    {
        return [
            'name' => $account->name,
            'type' => $account->type,
            'currency' => $account->currency,
            'balance' => $account->balance,
            'status' => $account->status,
        ];
    }
} 