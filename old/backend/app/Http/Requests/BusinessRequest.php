<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BusinessRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:businesses,email,' . ($this->business ? $this->business->id : ''),
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'timezone' => 'nullable|string|max:50',
            'currency' => 'nullable|string|max:3',
            'language' => 'nullable|string|max:10',
            'logo' => 'nullable|image|max:2048',
            'cover_image' => 'nullable|image|max:2048',
            'categories' => 'nullable|array',
            'categories.*' => 'exists:business_categories,id',
            'settings' => 'nullable|array',
            'operating_hours' => 'nullable|array',
            'loyalty_rules' => 'nullable|array'
        ];

        if ($this->isMethod('POST')) {
            $rules['email'] = 'required|email|unique:businesses,email';
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'name.required' => 'The business name is required.',
            'name.max' => 'The business name cannot exceed 255 characters.',
            'email.required' => 'The email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email address is already registered.',
            'phone.max' => 'The phone number cannot exceed 20 characters.',
            'website.url' => 'Please provide a valid website URL.',
            'website.max' => 'The website URL cannot exceed 255 characters.',
            'city.max' => 'The city name cannot exceed 100 characters.',
            'state.max' => 'The state name cannot exceed 100 characters.',
            'country.max' => 'The country name cannot exceed 100 characters.',
            'postal_code.max' => 'The postal code cannot exceed 20 characters.',
            'timezone.max' => 'The timezone cannot exceed 50 characters.',
            'currency.max' => 'The currency code cannot exceed 3 characters.',
            'language.max' => 'The language code cannot exceed 10 characters.',
            'logo.image' => 'The logo must be an image file.',
            'logo.max' => 'The logo file size cannot exceed 2MB.',
            'cover_image.image' => 'The cover image must be an image file.',
            'cover_image.max' => 'The cover image file size cannot exceed 2MB.',
            'categories.array' => 'The categories must be provided as an array.',
            'categories.*.exists' => 'One or more selected categories are invalid.',
            'settings.array' => 'The settings must be provided as an array.',
            'operating_hours.array' => 'The operating hours must be provided as an array.',
            'loyalty_rules.array' => 'The loyalty rules must be provided as an array.'
        ];
    }
} 