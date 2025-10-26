<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\BusinessSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BusinessSettingsController extends Controller
{
    protected $settingsService;

    public function __construct(BusinessSettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * Get business settings
     */
    public function show(Business $business)
    {
        try {
            $settings = $this->settingsService->getSettings($business);

            return response()->json([
                'status' => 'success',
                'data' => $settings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get business settings',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update business settings
     */
    public function update(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'notifications' => 'array',
            'notifications.email' => 'boolean',
            'notifications.sms' => 'boolean',
            'notifications.push' => 'boolean',
            'notifications.types' => 'array',
            'notifications.types.*' => 'string',
            'appointments' => 'array',
            'appointments.booking_interval' => 'integer|min:15',
            'appointments.advance_booking_days' => 'integer|min:1',
            'appointments.cancellation_policy' => 'string',
            'appointments.reminder_time' => 'integer|min:1',
            'loyalty' => 'array',
            'loyalty.points_expiry_days' => 'integer|min:0',
            'loyalty.minimum_points_redemption' => 'integer|min:0',
            'loyalty.points_to_currency_ratio' => 'numeric|min:0',
            'payment' => 'array',
            'payment.methods' => 'array',
            'payment.methods.*' => 'string',
            'payment.currency' => 'string|size:3',
            'payment.tax_rate' => 'numeric|min:0|max:100',
            'display' => 'array',
            'display.language' => 'string|size:2',
            'display.timezone' => 'string',
            'display.date_format' => 'string',
            'display.time_format' => 'string',
            'privacy' => 'array',
            'privacy.show_contact_info' => 'boolean',
            'privacy.show_reviews' => 'boolean',
            'privacy.show_ratings' => 'boolean',
            'privacy.show_staff' => 'boolean',
            'integration' => 'array',
            'integration.google_calendar' => 'boolean',
            'integration.stripe' => 'boolean',
            'integration.social_media' => 'array',
            'integration.social_media.*' => 'string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $settings = $this->settingsService->updateSettings($business, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Business settings updated successfully',
                'data' => $settings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update business settings',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset business settings to default
     */
    public function reset(Business $business)
    {
        try {
            $settings = $this->settingsService->resetSettings($business);

            return response()->json([
                'status' => 'success',
                'message' => 'Business settings reset to default',
                'data' => $settings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to reset business settings',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available settings options
     */
    public function options()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'notification_types' => [
                    'order_created',
                    'order_updated',
                    'order_cancelled',
                    'review_received',
                    'appointment_created',
                    'appointment_updated',
                    'appointment_cancelled',
                    'loyalty_points_earned',
                    'loyalty_points_redeemed',
                    'staff_assigned',
                    'verification_status'
                ],
                'payment_methods' => [
                    'cash',
                    'credit_card',
                    'debit_card',
                    'bank_transfer',
                    'digital_wallet',
                    'loyalty_points'
                ],
                'languages' => [
                    'en' => 'English',
                    'es' => 'Spanish',
                    'fr' => 'French',
                    'de' => 'German',
                    'it' => 'Italian',
                    'pt' => 'Portuguese',
                    'ru' => 'Russian',
                    'zh' => 'Chinese',
                    'ja' => 'Japanese',
                    'ko' => 'Korean'
                ],
                'timezones' => timezone_identifiers_list(),
                'date_formats' => [
                    'Y-m-d' => 'YYYY-MM-DD',
                    'd/m/Y' => 'DD/MM/YYYY',
                    'm/d/Y' => 'MM/DD/YYYY',
                    'd.m.Y' => 'DD.MM.YYYY',
                    'Y/m/d' => 'YYYY/MM/DD'
                ],
                'time_formats' => [
                    'H:i' => '24-hour (HH:mm)',
                    'h:i A' => '12-hour (hh:mm AM/PM)'
                ],
                'social_media_platforms' => [
                    'facebook',
                    'twitter',
                    'instagram',
                    'linkedin',
                    'youtube',
                    'tiktok'
                ]
            ]
        ]);
    }
} 