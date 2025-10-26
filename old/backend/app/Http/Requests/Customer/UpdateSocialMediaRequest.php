<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSocialMediaRequest extends FormRequest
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
            'social_media' => ['required', 'array'],
            'social_media.facebook' => ['sometimes', 'string', 'max:255'],
            'social_media.twitter' => ['sometimes', 'string', 'max:255'],
            'social_media.instagram' => ['sometimes', 'string', 'max:255'],
            'social_media.linkedin' => ['sometimes', 'string', 'max:255'],
            'social_media.youtube' => ['sometimes', 'string', 'max:255'],
            'social_media.tiktok' => ['sometimes', 'string', 'max:255'],
            'social_media.pinterest' => ['sometimes', 'string', 'max:255'],
            'social_media.website' => ['sometimes', 'string', 'max:255', 'url'],
        ];
    }
} 