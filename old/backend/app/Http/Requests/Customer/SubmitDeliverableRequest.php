<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class SubmitDeliverableRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:post,story,video,photo,article'],
            'content' => ['required', 'string'],
            'file' => ['nullable', 'file', 'max:10240'], // Max 10MB
            'platform' => ['required', 'string', 'in:instagram,facebook,twitter,youtube,tiktok'],
            'post_url' => ['nullable', 'url'],
            'engagement_metrics' => ['nullable', 'array'],
            'engagement_metrics.views' => ['nullable', 'integer', 'min:0'],
            'engagement_metrics.likes' => ['nullable', 'integer', 'min:0'],
            'engagement_metrics.comments' => ['nullable', 'integer', 'min:0'],
            'engagement_metrics.shares' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
} 