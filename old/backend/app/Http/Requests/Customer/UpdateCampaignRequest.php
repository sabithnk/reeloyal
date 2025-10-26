<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCampaignRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'type' => ['sometimes', 'string', 'in:product_review,sponsored_post,affiliate_marketing,collaboration'],
            'status' => ['sometimes', 'string', 'in:pending,active,paused,completed,cancelled'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after:start_date'],
            'budget' => ['sometimes', 'numeric', 'min:0'],
            'commission_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'requirements' => ['sometimes', 'array'],
            'requirements.content' => ['nullable', 'array'],
            'requirements.posting' => ['nullable', 'array'],
            'requirements.timeline' => ['nullable', 'array'],
            'requirements.quality' => ['nullable', 'array'],
            'deliverables' => ['sometimes', 'array'],
            'guidelines' => ['sometimes', 'array'],
            'products' => ['sometimes', 'array'],
            'products.*.product_id' => ['required', 'exists:products,id'],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
            'products.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
} 