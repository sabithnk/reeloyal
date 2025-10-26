<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewResponseRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'response' => 'required|string|min:10|max:1000'
        ];
    }

    public function messages()
    {
        return [
            'response.required' => 'The response text is required.',
            'response.min' => 'The response text must be at least 10 characters.',
            'response.max' => 'The response text cannot exceed 1000 characters.'
        ];
    }
} 