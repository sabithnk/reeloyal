<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\FinancialBudget;
use App\Models\FinancialInvoice;
use App\Models\FinancialPayment;
use App\Models\FinancialCategory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ValidationService
{
    public function validateTransaction(array $data)
    {
        $rules = [
            'account_id' => 'required|exists:financial_accounts,id',
            'category_id' => 'required|exists:financial_categories,id',
            'type' => 'required|in:income,expense,transfer',
            'amount' => 'required|numeric|min:0',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'reference_number' => 'nullable|string|max:100',
            'is_company_transaction' => 'required|boolean',
            'company_id' => 'required_if:is_company_transaction,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_transaction,false|exists:chapters,id',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Additional validation for transfer type
        if ($data['type'] === 'transfer') {
            $this->validateTransferTransaction($data);
        }

        return $validator->validated();
    }

    public function validateBudget(array $data)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'fiscal_year' => 'required|integer|min:2000|max:2100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_company_budget' => 'required|boolean',
            'company_id' => 'required_if:is_company_budget,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_budget,false|exists:chapters,id',
            'items' => 'required|array|min:1',
            'items.*.category_id' => 'required|exists:financial_categories,id',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.description' => 'required|string|max:1000',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function validateInvoice(array $data)
    {
        $rules = [
            'invoice_number' => 'required|string|max:100|unique:financial_invoices,invoice_number',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after:invoice_date',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string|max:1000',
            'is_company_invoice' => 'required|boolean',
            'company_id' => 'required_if:is_company_invoice,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_invoice,false|exists:chapters,id',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:1000',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function validatePayment(array $data)
    {
        $rules = [
            'account_id' => 'required|exists:financial_accounts,id',
            'amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'description' => 'required|string|max:1000',
            'is_company_payment' => 'required|boolean',
            'company_id' => 'required_if:is_company_payment,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_payment,false|exists:chapters,id',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function validateAccount(array $data)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'currency' => 'required|string|size:3',
            'opening_balance' => 'required|numeric',
            'opening_balance_date' => 'required|date',
            'is_company_account' => 'required|boolean',
            'company_id' => 'required_if:is_company_account,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_account,false|exists:chapters,id',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function validateCategory(array $data)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'type' => 'required|in:income,expense',
            'parent_id' => 'nullable|exists:financial_categories,id',
            'is_company_category' => 'required|boolean',
            'company_id' => 'required_if:is_company_category,true|exists:companies,id',
            'chapter_id' => 'required_if:is_company_category,false|exists:chapters,id',
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Additional validation for parent category
        if (isset($data['parent_id'])) {
            $this->validateParentCategory($data);
        }

        return $validator->validated();
    }

    protected function validateTransferTransaction(array $data)
    {
        if (!isset($data['destination_account_id'])) {
            throw ValidationException::withMessages([
                'destination_account_id' => 'Destination account is required for transfer transactions.',
            ]);
        }

        if ($data['account_id'] === $data['destination_account_id']) {
            throw ValidationException::withMessages([
                'destination_account_id' => 'Source and destination accounts must be different.',
            ]);
        }

        $sourceAccount = FinancialAccount::findOrFail($data['account_id']);
        $destinationAccount = FinancialAccount::findOrFail($data['destination_account_id']);

        if ($sourceAccount->currency !== $destinationAccount->currency) {
            throw ValidationException::withMessages([
                'destination_account_id' => 'Source and destination accounts must have the same currency.',
            ]);
        }
    }

    protected function validateParentCategory(array $data)
    {
        $parentCategory = FinancialCategory::findOrFail($data['parent_id']);

        if ($parentCategory->type !== $data['type']) {
            throw ValidationException::withMessages([
                'parent_id' => 'Parent category must be of the same type.',
            ]);
        }

        if ($parentCategory->is_company_category !== $data['is_company_category']) {
            throw ValidationException::withMessages([
                'parent_id' => 'Parent category must be of the same scope (company/chapter).',
            ]);
        }

        if ($data['is_company_category']) {
            if ($parentCategory->company_id !== $data['company_id']) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Parent category must belong to the same company.',
                ]);
            }
        } else {
            if ($parentCategory->chapter_id !== $data['chapter_id']) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Parent category must belong to the same chapter.',
                ]);
            }
        }
    }
} 