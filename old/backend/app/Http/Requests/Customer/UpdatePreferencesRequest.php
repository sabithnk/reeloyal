<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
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
            'preferences' => ['required', 'array'],
            'preferences.notifications' => ['sometimes', 'array'],
            'preferences.notifications.email' => ['sometimes', 'boolean'],
            'preferences.notifications.push' => ['sometimes', 'boolean'],
            'preferences.notifications.sms' => ['sometimes', 'boolean'],
            'preferences.privacy' => ['sometimes', 'array'],
            'preferences.privacy.profile_visibility' => ['sometimes', 'string', 'in:public,private,friends'],
            'preferences.privacy.show_email' => ['sometimes', 'boolean'],
            'preferences.privacy.show_phone' => ['sometimes', 'boolean'],
            'preferences.privacy.show_address' => ['sometimes', 'boolean'],
            'preferences.preferences' => ['sometimes', 'array'],
            'preferences.preferences.language' => ['sometimes', 'string', 'in:en,es,fr,de,it,pt,ru,zh,ja,ko'],
            'preferences.preferences.currency' => ['sometimes', 'string', 'in:USD,EUR,GBP,JPY,AUD,CAD,CHF,CNY'],
            'preferences.preferences.timezone' => ['sometimes', 'string', 'timezone'],
        ];
    }
} 