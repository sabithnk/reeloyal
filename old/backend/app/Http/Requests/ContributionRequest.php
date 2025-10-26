<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContributionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'member_id' => ['required', 'exists:members,id'],
            'type' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', Rule::in(['pending', 'completed', 'failed', 'refunded'])],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_recurring' => ['boolean'],
            'recurring_frequency' => ['nullable', 'required_if:is_recurring,true', 'string', 'max:50'],
            'recurring_end_date' => ['nullable', 'required_if:is_recurring,true', 'date', 'after:payment_date'],
            'is_tax_deductible' => ['boolean'],
            'tax_deduction_amount' => ['nullable', 'required_if:is_tax_deductible,true', 'numeric', 'min:0'],
            'is_anonymous' => ['boolean'],
            'is_public' => ['boolean'],
            'receipt' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ];

        // Add validation rules for specific contribution types
        if ($this->type === 'membership_fee') {
            $rules['membership_period'] = ['required', 'string', 'max:50'];
            $rules['membership_type'] = ['required', 'string', 'max:50'];
        } elseif ($this->type === 'event_fee') {
            $rules['event_id'] = ['required', 'exists:events,id'];
        } elseif ($this->type === 'donation') {
            $rules['donation_campaign'] = ['nullable', 'string', 'max:100'];
            $rules['donation_purpose'] = ['nullable', 'string', 'max:255'];
        } elseif ($this->type === 'sponsorship') {
            $rules['sponsorship_level'] = ['required', 'string', 'max:50'];
            $rules['sponsorship_benefits'] = ['nullable', 'string', 'max:1000'];
            $rules['sponsorship_duration'] = ['required', 'string', 'max:50'];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'member_id.required' => 'Please select a member',
            'member_id.exists' => 'The selected member does not exist',
            'type.required' => 'Please select a contribution type',
            'amount.required' => 'Please enter the contribution amount',
            'amount.numeric' => 'The amount must be a number',
            'amount.min' => 'The amount must be greater than 0',
            'payment_method.required' => 'Please select a payment method',
            'payment_date.required' => 'Please select a payment date',
            'payment_date.date' => 'Please enter a valid date',
            'status.required' => 'Please select a status',
            'status.in' => 'The selected status is invalid',
            'receipt.file' => 'The receipt must be a file',
            'receipt.max' => 'The receipt file size must not exceed 10MB',
            'receipt.mimes' => 'The receipt must be a PDF or image file',
            'membership_period.required' => 'Please select a membership period',
            'membership_type.required' => 'Please select a membership type',
            'event_id.required' => 'Please select an event',
            'event_id.exists' => 'The selected event does not exist',
            'sponsorship_level.required' => 'Please select a sponsorship level',
            'sponsorship_duration.required' => 'Please select a sponsorship duration',
            'recurring_frequency.required_if' => 'Please select a recurring frequency',
            'recurring_end_date.required_if' => 'Please select a recurring end date',
            'recurring_end_date.after' => 'The recurring end date must be after the payment date',
            'tax_deduction_amount.required_if' => 'Please enter the tax deduction amount',
            'tax_deduction_amount.numeric' => 'The tax deduction amount must be a number',
            'tax_deduction_amount.min' => 'The tax deduction amount must be greater than 0',
        ];
    }
} 