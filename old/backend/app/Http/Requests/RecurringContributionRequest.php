<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecurringContributionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'member_id' => ['required', 'exists:members,id'],
            'contribution_type_id' => ['required', 'exists:contribution_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'frequency' => ['required', 'string', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'max_occurrences' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', Rule::in(['active', 'paused', 'cancelled'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_tax_deductible' => ['boolean'],
            'tax_deduction_amount' => ['nullable', 'required_if:is_tax_deductible,true', 'numeric', 'min:0'],
            'is_anonymous' => ['boolean'],
            'is_public' => ['boolean'],
            'payment_details' => ['nullable', 'array'],
            'payment_details.card_number' => ['nullable', 'string', 'max:19'],
            'payment_details.expiry_date' => ['nullable', 'string', 'max:5'],
            'payment_details.cvv' => ['nullable', 'string', 'max:4'],
            'payment_details.billing_address' => ['nullable', 'string', 'max:255'],
            'payment_details.billing_city' => ['nullable', 'string', 'max:100'],
            'payment_details.billing_state' => ['nullable', 'string', 'max:100'],
            'payment_details.billing_zip' => ['nullable', 'string', 'max:20'],
            'payment_details.billing_country' => ['nullable', 'string', 'max:100']
        ];
    }

    public function messages()
    {
        return [
            'member_id.required' => 'Please select a member',
            'member_id.exists' => 'The selected member does not exist',
            'contribution_type_id.required' => 'Please select a contribution type',
            'contribution_type_id.exists' => 'The selected contribution type does not exist',
            'amount.required' => 'Please enter the contribution amount',
            'amount.numeric' => 'The amount must be a number',
            'amount.min' => 'The amount must be greater than 0',
            'frequency.required' => 'Please select a frequency',
            'frequency.in' => 'The selected frequency is invalid',
            'start_date.required' => 'Please select a start date',
            'start_date.date' => 'Please enter a valid date',
            'start_date.after_or_equal' => 'The start date must be today or a future date',
            'end_date.date' => 'Please enter a valid date',
            'end_date.after' => 'The end date must be after the start date',
            'max_occurrences.integer' => 'The maximum occurrences must be a number',
            'max_occurrences.min' => 'The maximum occurrences must be at least 1',
            'payment_method.required' => 'Please select a payment method',
            'status.required' => 'Please select a status',
            'status.in' => 'The selected status is invalid',
            'tax_deduction_amount.required_if' => 'Please enter the tax deduction amount',
            'tax_deduction_amount.numeric' => 'The tax deduction amount must be a number',
            'tax_deduction_amount.min' => 'The tax deduction amount must be greater than 0',
            'payment_details.card_number.max' => 'The card number must not exceed 19 characters',
            'payment_details.expiry_date.max' => 'The expiry date must not exceed 5 characters',
            'payment_details.cvv.max' => 'The CVV must not exceed 4 characters',
            'payment_details.billing_address.max' => 'The billing address must not exceed 255 characters',
            'payment_details.billing_city.max' => 'The billing city must not exceed 100 characters',
            'payment_details.billing_state.max' => 'The billing state must not exceed 100 characters',
            'payment_details.billing_zip.max' => 'The billing zip must not exceed 20 characters',
            'payment_details.billing_country.max' => 'The billing country must not exceed 100 characters'
        ];
    }
} 