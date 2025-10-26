<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'type' => 'sometimes|required|string|in:order,product,customer,staff,system,promotion',
            'title' => 'sometimes|required|string|max:255',
            'message' => 'sometimes|required|string',
            'priority' => 'sometimes|required|string|in:low,medium,high,urgent',
            'status' => 'sometimes|required|string|in:draft,scheduled,sent,failed',
            'scheduled_at' => 'nullable|date|after:now',
            'recipients' => 'sometimes|required|array',
            'recipients.*' => 'exists:users,id',
            'channels' => 'sometimes|required|array',
            'channels.*' => 'string|in:email,sms,push,web',
            'data' => 'nullable|array',
            'data.*' => 'string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'conditions' => 'nullable|array',
            'conditions.*.field' => 'required|string',
            'conditions.*.operator' => 'required|string|in:equals,not_equals,contains,not_contains,greater_than,less_than',
            'conditions.*.value' => 'required|string',
            'template_id' => 'nullable|exists:notification_templates,id',
            'template_data' => 'nullable|array',
            'template_data.*' => 'string'
        ];
    }

    public function messages()
    {
        return [
            'type.required' => 'The notification type is required.',
            'type.in' => 'The notification type must be one of: order, product, customer, staff, system, promotion.',
            'title.required' => 'The notification title is required.',
            'title.max' => 'The notification title may not exceed 255 characters.',
            'message.required' => 'The notification message is required.',
            'priority.required' => 'The notification priority is required.',
            'priority.in' => 'The notification priority must be one of: low, medium, high, urgent.',
            'status.required' => 'The notification status is required.',
            'status.in' => 'The notification status must be one of: draft, scheduled, sent, failed.',
            'scheduled_at.date' => 'The scheduled date must be a valid date.',
            'scheduled_at.after' => 'The scheduled date must be in the future.',
            'recipients.required' => 'At least one recipient is required.',
            'recipients.*.exists' => 'One or more selected recipients do not exist.',
            'channels.required' => 'At least one notification channel is required.',
            'channels.*.in' => 'Invalid notification channel specified.',
            'attachments.*.file' => 'The attachment must be a file.',
            'attachments.*.mimes' => 'The attachment must be a file of type: pdf, jpg, jpeg, png, doc, docx.',
            'attachments.*.max' => 'The attachment may not be greater than 5MB.',
            'conditions.*.field.required' => 'The condition field is required.',
            'conditions.*.operator.required' => 'The condition operator is required.',
            'conditions.*.operator.in' => 'Invalid condition operator specified.',
            'conditions.*.value.required' => 'The condition value is required.',
            'template_id.exists' => 'The selected notification template does not exist.'
        ];
    }
} 