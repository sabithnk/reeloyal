<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('businesses')->ignore($this->business)
            ],
            'description' => 'sometimes|required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'address' => 'sometimes|required|string|max:255',
            'city' => 'sometimes|required|string|max:100',
            'state' => 'sometimes|required|string|max:100',
            'country' => 'sometimes|required|string|max:100',
            'postal_code' => 'sometimes|required|string|max:20',
            'phone' => 'sometimes|required|string|max:20',
            'email' => 'sometimes|required|email|max:255',
            'website' => 'nullable|url|max:255',
            'social_media' => 'nullable|array',
            'social_media.*' => 'url|max:255',
            'tax_id' => 'nullable|string|max:50',
            'registration_number' => 'nullable|string|max:50',
            'type' => 'sometimes|required|string|in:retail,service,restaurant,other',
            'features' => 'nullable|array',
            'features.*' => 'string',
            'settings' => 'nullable|array',
            'settings.*' => 'string',
            'meta_data' => 'nullable|array',
            'categories' => 'sometimes|required|array',
            'categories.*' => 'exists:business_categories,id',
            'operating_hours' => 'sometimes|required|array',
            'operating_hours.*.day' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'operating_hours.*.open_time' => 'required|date_format:H:i',
            'operating_hours.*.close_time' => 'required|date_format:H:i|after:operating_hours.*.open_time',
            'operating_hours.*.is_closed' => 'required|boolean',
            'loyalty_rules' => 'nullable|array',
            'loyalty_rules.points_per_currency' => 'required_with:loyalty_rules|numeric|min:0',
            'loyalty_rules.minimum_points_redemption' => 'required_with:loyalty_rules|integer|min:0',
            'loyalty_rules.points_expiry_days' => 'required_with:loyalty_rules|integer|min:0',
            'loyalty_rules.reward_types' => 'required_with:loyalty_rules|array',
            'loyalty_rules.reward_types.*' => 'string|in:discount,free_product,free_shipping,cashback'
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'The business name is required.',
            'slug.required' => 'The business slug is required.',
            'slug.unique' => 'This business slug is already taken.',
            'description.required' => 'The business description is required.',
            'logo.image' => 'The logo must be an image file.',
            'logo.mimes' => 'The logo must be a file of type: jpeg, png, jpg, gif.',
            'logo.max' => 'The logo may not be greater than 2MB.',
            'cover_image.image' => 'The cover image must be an image file.',
            'cover_image.mimes' => 'The cover image must be a file of type: jpeg, png, jpg, gif.',
            'cover_image.max' => 'The cover image may not be greater than 2MB.',
            'address.required' => 'The business address is required.',
            'city.required' => 'The city is required.',
            'state.required' => 'The state is required.',
            'country.required' => 'The country is required.',
            'postal_code.required' => 'The postal code is required.',
            'phone.required' => 'The phone number is required.',
            'email.required' => 'The email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'website.url' => 'Please provide a valid website URL.',
            'social_media.*.url' => 'Please provide valid social media URLs.',
            'type.required' => 'The business type is required.',
            'type.in' => 'The business type must be one of: retail, service, restaurant, other.',
            'categories.required' => 'At least one category must be selected.',
            'categories.*.exists' => 'One or more selected categories are invalid.',
            'operating_hours.required' => 'Operating hours are required.',
            'operating_hours.*.day.required' => 'The day is required for each operating hour entry.',
            'operating_hours.*.day.in' => 'Invalid day specified.',
            'operating_hours.*.open_time.required' => 'The opening time is required.',
            'operating_hours.*.open_time.date_format' => 'The opening time must be in HH:mm format.',
            'operating_hours.*.close_time.required' => 'The closing time is required.',
            'operating_hours.*.close_time.date_format' => 'The closing time must be in HH:mm format.',
            'operating_hours.*.close_time.after' => 'The closing time must be after the opening time.',
            'operating_hours.*.is_closed.required' => 'Please specify if the business is closed on this day.',
            'loyalty_rules.points_per_currency.required_with' => 'Points per currency is required when loyalty rules are specified.',
            'loyalty_rules.points_per_currency.numeric' => 'Points per currency must be a number.',
            'loyalty_rules.points_per_currency.min' => 'Points per currency must be greater than or equal to 0.',
            'loyalty_rules.minimum_points_redemption.required_with' => 'Minimum points for redemption is required when loyalty rules are specified.',
            'loyalty_rules.minimum_points_redemption.integer' => 'Minimum points for redemption must be an integer.',
            'loyalty_rules.minimum_points_redemption.min' => 'Minimum points for redemption must be greater than or equal to 0.',
            'loyalty_rules.points_expiry_days.required_with' => 'Points expiry days is required when loyalty rules are specified.',
            'loyalty_rules.points_expiry_days.integer' => 'Points expiry days must be an integer.',
            'loyalty_rules.points_expiry_days.min' => 'Points expiry days must be greater than or equal to 0.',
            'loyalty_rules.reward_types.required_with' => 'Reward types are required when loyalty rules are specified.',
            'loyalty_rules.reward_types.*.in' => 'Invalid reward type specified.'
        ];
    }
} 