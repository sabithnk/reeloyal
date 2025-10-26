<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialInvoice;
use App\Models\FinancialPayment;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\Financial\LowBalanceAlert;
use App\Notifications\Financial\TransactionCreated;
use App\Notifications\Financial\TransactionApproved;
use App\Notifications\Financial\TransactionRejected;
use App\Notifications\Financial\BudgetApproved;
use App\Notifications\Financial\BudgetRejected;
use App\Notifications\Financial\InvoiceCreated;
use App\Notifications\Financial\InvoicePaid;
use App\Notifications\Financial\InvoiceOverdue;
use App\Notifications\Financial\PaymentCreated;
use App\Notifications\Financial\PaymentApproved;
use App\Notifications\Financial\PaymentRejected;

class NotificationService
{
    public function notifyTransactionCreated(FinancialTransaction $transaction)
    {
        $users = $this->getUsersToNotify($transaction);
        Notification::send($users, new TransactionCreated($transaction));
    }

    public function notifyTransactionApproved(FinancialTransaction $transaction)
    {
        $users = $this->getUsersToNotify($transaction);
        Notification::send($users, new TransactionApproved($transaction));
    }

    public function notifyTransactionRejected(FinancialTransaction $transaction)
    {
        $users = $this->getUsersToNotify($transaction);
        Notification::send($users, new TransactionRejected($transaction));
    }

    public function notifyBudgetApproved(FinancialBudget $budget)
    {
        $users = $this->getUsersToNotify($budget);
        Notification::send($users, new BudgetApproved($budget));
    }

    public function notifyBudgetRejected(FinancialBudget $budget)
    {
        $users = $this->getUsersToNotify($budget);
        Notification::send($users, new BudgetRejected($budget));
    }

    public function notifyInvoiceCreated(FinancialInvoice $invoice)
    {
        $users = $this->getUsersToNotify($invoice);
        Notification::send($users, new InvoiceCreated($invoice));
    }

    public function notifyInvoicePaid(FinancialInvoice $invoice)
    {
        $users = $this->getUsersToNotify($invoice);
        Notification::send($users, new InvoicePaid($invoice));
    }

    public function notifyInvoiceOverdue(FinancialInvoice $invoice)
    {
        $users = $this->getUsersToNotify($invoice);
        Notification::send($users, new InvoiceOverdue($invoice));
    }

    public function notifyPaymentCreated(FinancialPayment $payment)
    {
        $users = $this->getUsersToNotify($payment);
        Notification::send($users, new PaymentCreated($payment));
    }

    public function notifyPaymentApproved(FinancialPayment $payment)
    {
        $users = $this->getUsersToNotify($payment);
        Notification::send($users, new PaymentApproved($payment));
    }

    public function notifyPaymentRejected(FinancialPayment $payment)
    {
        $users = $this->getUsersToNotify($payment);
        Notification::send($users, new PaymentRejected($payment));
    }

    public function checkAndNotifyLowBalance(FinancialAccount $account)
    {
        if ($account->balance <= $account->low_balance_threshold) {
            $users = $this->getUsersToNotify($account);
            Notification::send($users, new LowBalanceAlert($account));
        }
    }

    protected function getUsersToNotify($model)
    {
        $users = collect();

        if ($model instanceof FinancialTransaction) {
            // Notify transaction creator
            $users->push($model->created_by_user);

            // Notify account owner
            $users->push($model->account->created_by_user);

            // Notify chapter/company admins
            if ($model->is_company_transaction) {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'company_admin');
                    })->where('company_id', $model->company_id)->get()
                );
            } else {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'chapter_admin');
                    })->where('chapter_id', $model->chapter_id)->get()
                );
            }
        } elseif ($model instanceof FinancialBudget) {
            // Notify budget creator
            $users->push($model->created_by_user);

            // Notify chapter/company admins
            if ($model->is_company_budget) {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'company_admin');
                    })->where('company_id', $model->company_id)->get()
                );
            } else {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'chapter_admin');
                    })->where('chapter_id', $model->chapter_id)->get()
                );
            }
        } elseif ($model instanceof FinancialInvoice) {
            // Notify invoice creator
            $users->push($model->created_by_user);

            // Notify customer
            if ($model->customer_email) {
                $users->push(User::where('email', $model->customer_email)->first());
            }

            // Notify chapter/company admins
            if ($model->is_company_invoice) {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'company_admin');
                    })->where('company_id', $model->company_id)->get()
                );
            } else {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'chapter_admin');
                    })->where('chapter_id', $model->chapter_id)->get()
                );
            }
        } elseif ($model instanceof FinancialPayment) {
            // Notify payment creator
            $users->push($model->created_by_user);

            // Notify account owner
            $users->push($model->account->created_by_user);

            // Notify chapter/company admins
            if ($model->is_company_payment) {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'company_admin');
                    })->where('company_id', $model->company_id)->get()
                );
            } else {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'chapter_admin');
                    })->where('chapter_id', $model->chapter_id)->get()
                );
            }
        } elseif ($model instanceof FinancialAccount) {
            // Notify account owner
            $users->push($model->created_by_user);

            // Notify chapter/company admins
            if ($model->is_company_account) {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'company_admin');
                    })->where('company_id', $model->company_id)->get()
                );
            } else {
                $users = $users->merge(
                    User::whereHas('roles', function ($query) {
                        $query->where('name', 'chapter_admin');
                    })->where('chapter_id', $model->chapter_id)->get()
                );
            }
        }

        return $users->unique('id');
    }
} 