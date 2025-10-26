<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FlagReviewRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'reason' => 'required|string|min:10|max:500'
        ];
    }

    public function messages()
    {
        return [
            'reason.required' => 'The flag reason is required.',
            'reason.min' => 'The flag reason must be at least 10 characters.',
            'reason.max' => 'The flag reason cannot exceed 500 characters.'
        ];
    }
} 