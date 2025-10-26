<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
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
            'rating' => 'sometimes|required|integer|min:1|max:5',
            'comment' => 'sometimes|required|string|min:10|max:1000',
            'images' => 'sometimes|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Please provide a rating',
            'rating.integer' => 'Rating must be a number',
            'rating.min' => 'Rating must be at least 1',
            'rating.max' => 'Rating cannot be more than 5',
            'comment.required' => 'Please provide a comment',
            'comment.min' => 'Comment must be at least 10 characters',
            'comment.max' => 'Comment cannot exceed 1000 characters',
            'images.array' => 'Images must be provided as an array',
            'images.max' => 'Maximum 5 images allowed',
            'images.*.image' => 'File must be an image',
            'images.*.mimes' => 'Image must be in jpeg, png, jpg, or gif format',
            'images.*.max' => 'Image size cannot exceed 2MB'
        ];
    }
} 