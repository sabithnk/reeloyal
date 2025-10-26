<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStaffRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string|in:admin,manager,staff',
            'permissions' => 'required|array',
            'permissions.*' => 'string|in:manage_products,manage_orders,manage_customers,manage_staff,manage_settings,view_reports,manage_loyalty,manage_reviews',
            'status' => 'required|string|in:active,inactive,suspended',
            'joined_at' => 'required|date',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'salary' => 'nullable|numeric|min:0',
            'bank_details' => 'nullable|array',
            'bank_details.account_number' => 'required_with:bank_details|string',
            'bank_details.bank_name' => 'required_with:bank_details|string',
            'bank_details.branch_code' => 'required_with:bank_details|string',
            'bank_details.account_type' => 'required_with:bank_details|string|in:savings,checking',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.name' => 'required_with:emergency_contact|string',
            'emergency_contact.relationship' => 'required_with:emergency_contact|string',
            'emergency_contact.phone' => 'required_with:emergency_contact|string',
            'documents' => 'nullable|array',
            'documents.*.type' => 'required|string|in:id_proof,address_proof,qualification,other',
            'documents.*.file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ];
    }

    public function messages()
    {
        return [
            'user_id.required' => 'The user ID is required.',
            'user_id.exists' => 'The selected user does not exist.',
            'role.required' => 'The role is required.',
            'role.in' => 'The role must be one of: admin, manager, staff.',
            'permissions.required' => 'At least one permission is required.',
            'permissions.*.in' => 'Invalid permission specified.',
            'status.required' => 'The status is required.',
            'status.in' => 'The status must be one of: active, inactive, suspended.',
            'joined_at.required' => 'The joining date is required.',
            'joined_at.date' => 'The joining date must be a valid date.',
            'commission_rate.numeric' => 'The commission rate must be a number.',
            'commission_rate.min' => 'The commission rate must be at least 0.',
            'commission_rate.max' => 'The commission rate cannot exceed 100.',
            'salary.numeric' => 'The salary must be a number.',
            'salary.min' => 'The salary must be at least 0.',
            'bank_details.account_number.required_with' => 'The account number is required when bank details are provided.',
            'bank_details.bank_name.required_with' => 'The bank name is required when bank details are provided.',
            'bank_details.branch_code.required_with' => 'The branch code is required when bank details are provided.',
            'bank_details.account_type.required_with' => 'The account type is required when bank details are provided.',
            'bank_details.account_type.in' => 'The account type must be either savings or checking.',
            'emergency_contact.name.required_with' => 'The emergency contact name is required when emergency contact details are provided.',
            'emergency_contact.relationship.required_with' => 'The relationship is required when emergency contact details are provided.',
            'emergency_contact.phone.required_with' => 'The emergency contact phone is required when emergency contact details are provided.',
            'documents.*.type.required' => 'The document type is required.',
            'documents.*.type.in' => 'Invalid document type specified.',
            'documents.*.file.required' => 'The document file is required.',
            'documents.*.file.file' => 'The document must be a file.',
            'documents.*.file.mimes' => 'The document must be a file of type: pdf, jpg, jpeg, png.',
            'documents.*.file.max' => 'The document may not be greater than 5MB.'
        ];
    }
} 