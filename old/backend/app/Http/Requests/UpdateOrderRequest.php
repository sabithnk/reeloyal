<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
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
            'status' => 'sometimes|required|in:pending,processing,completed,cancelled',
            'payment_status' => 'sometimes|required|in:pending,paid,failed,refunded',
            'shipping_address' => 'sometimes|required|array',
            'shipping_address.street' => 'required_with:shipping_address|string',
            'shipping_address.city' => 'required_with:shipping_address|string',
            'shipping_address.state' => 'required_with:shipping_address|string',
            'shipping_address.country' => 'required_with:shipping_address|string',
            'shipping_address.postal_code' => 'required_with:shipping_address|string',
            'billing_address' => 'sometimes|required|array',
            'billing_address.street' => 'required_with:billing_address|string',
            'billing_address.city' => 'required_with:billing_address|string',
            'billing_address.state' => 'required_with:billing_address|string',
            'billing_address.country' => 'required_with:billing_address|string',
            'billing_address.postal_code' => 'required_with:billing_address|string',
            'delivery' => 'sometimes|required|array',
            'delivery.status' => 'required_with:delivery|in:pending,picked_up,in_transit,delivered',
            'delivery.address' => 'required_with:delivery|array',
            'delivery.address.street' => 'required_with:delivery.address|string',
            'delivery.address.city' => 'required_with:delivery.address|string',
            'delivery.address.state' => 'required_with:delivery.address|string',
            'delivery.address.country' => 'required_with:delivery.address|string',
            'delivery.address.postal_code' => 'required_with:delivery.address|string',
            'delivery.estimated_delivery_time' => 'required_with:delivery|date|after:now',
            'notes' => 'sometimes|string|max:500'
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
            'status.required' => 'Status is required',
            'status.in' => 'Invalid status',
            'payment_status.required' => 'Payment status is required',
            'payment_status.in' => 'Invalid payment status',
            'shipping_address.required' => 'Shipping address is required',
            'shipping_address.street.required_with' => 'Street address is required',
            'shipping_address.city.required_with' => 'City is required',
            'shipping_address.state.required_with' => 'State is required',
            'shipping_address.country.required_with' => 'Country is required',
            'shipping_address.postal_code.required_with' => 'Postal code is required',
            'billing_address.required' => 'Billing address is required',
            'billing_address.street.required_with' => 'Street address is required',
            'billing_address.city.required_with' => 'City is required',
            'billing_address.state.required_with' => 'State is required',
            'billing_address.country.required_with' => 'Country is required',
            'billing_address.postal_code.required_with' => 'Postal code is required',
            'delivery.required' => 'Delivery information is required',
            'delivery.status.required_with' => 'Delivery status is required',
            'delivery.status.in' => 'Invalid delivery status',
            'delivery.address.required_with' => 'Delivery address is required',
            'delivery.address.street.required_with' => 'Street address is required',
            'delivery.address.city.required_with' => 'City is required',
            'delivery.address.state.required_with' => 'State is required',
            'delivery.address.country.required_with' => 'Country is required',
            'delivery.address.postal_code.required_with' => 'Postal code is required',
            'delivery.estimated_delivery_time.required_with' => 'Estimated delivery time is required',
            'delivery.estimated_delivery_time.after' => 'Estimated delivery time must be in the future',
            'notes.max' => 'Notes cannot exceed 500 characters'
        ];
    }
} 