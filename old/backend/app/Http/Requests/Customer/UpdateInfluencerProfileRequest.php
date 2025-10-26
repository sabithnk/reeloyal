<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInfluencerProfileRequest extends FormRequest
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
            'tier' => ['sometimes', 'string', 'in:micro,macro,mega'],
            'specialization' => ['sometimes', 'string', 'max:255'],
            'bio' => ['sometimes', 'string', 'max:1000'],
            'website' => ['sometimes', 'string', 'max:255', 'url'],
            'content_categories' => ['sometimes', 'array'],
            'content_categories.*' => ['string', 'max:255'],
        ];
    }
} 