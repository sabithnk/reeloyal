<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\BusinessSettingsService;
use App\Http\Requests\Business\Settings\UpdateProfileRequest;
use App\Http\Requests\Business\Settings\UpdateSettingsRequest;
use App\Http\Requests\Business\Settings\UpdateIntegrationRequest;
use App\Http\Requests\Business\Settings\UpdateNotificationRequest;
use App\Http\Resources\BusinessResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessSettingsController extends Controller
{
    protected $settingsService;

    public function __construct(BusinessSettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * Get business profile
     */
    public function profile(Request $request): JsonResponse
    {
        $profile = $this->settingsService->getBusinessProfile(
            $request->user()->business_id
        );

        return $this->successResponse(
            new BusinessResource($profile)
        );
    }

    /**
     * Update business profile
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $profile = $this->settingsService->updateBusinessProfile(
            $request->user()->business_id,
            $request->validated()
        );

        return $this->successResponse(
            new BusinessResource($profile),
            'Business profile updated successfully'
        );
    }

    /**
     * Get business settings
     */
    public function settings(Request $request): JsonResponse
    {
        $settings = $this->settingsService->getBusinessSettings(
            $request->user()->business_id
        );

        return $this->successResponse($settings);
    }

    /**
     * Update business settings
     */
    public function updateSettings(UpdateSettingsRequest $request): JsonResponse
    {
        $settings = $this->settingsService->updateBusinessSettings(
            $request->user()->business_id,
            $request->validated()
        );

        return $this->successResponse(
            $settings,
            'Business settings updated successfully'
        );
    }

    /**
     * Get business configuration
     */
    public function configuration(Request $request): JsonResponse
    {
        $config = $this->settingsService->getBusinessConfiguration(
            $request->user()->business_id
        );

        return $this->successResponse($config);
    }

    /**
     * Update business configuration
     */
    public function updateConfiguration(Request $request): JsonResponse
    {
        $request->validate([
            'currency' => 'required|string|size:3',
            'timezone' => 'required|string',
            'date_format' => 'required|string',
            'time_format' => 'required|string',
            'language' => 'required|string|size:2',
            'tax_settings' => 'required|array',
            'tax_settings.enabled' => 'required|boolean',
            'tax_settings.rate' => 'required_if:tax_settings.enabled,true|numeric|min:0|max:100',
            'tax_settings.inclusive' => 'required|boolean',
            'tax_settings.display_prices' => 'required|string|in:with_tax,without_tax,both',
        ]);

        $config = $this->settingsService->updateBusinessConfiguration(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            $config,
            'Business configuration updated successfully'
        );
    }

    /**
     * Get business integrations
     */
    public function integrations(Request $request): JsonResponse
    {
        $integrations = $this->settingsService->getBusinessIntegrations(
            $request->user()->business_id
        );

        return $this->successResponse($integrations);
    }

    /**
     * Update business integration
     */
    public function updateIntegration(UpdateIntegrationRequest $request, string $integration): JsonResponse
    {
        $result = $this->settingsService->updateBusinessIntegration(
            $request->user()->business_id,
            $integration,
            $request->validated()
        );

        return $this->successResponse(
            $result,
            'Integration updated successfully'
        );
    }

    /**
     * Test business integration
     */
    public function testIntegration(Request $request, string $integration): JsonResponse
    {
        $result = $this->settingsService->testBusinessIntegration(
            $request->user()->business_id,
            $integration
        );

        return $this->successResponse(
            $result,
            'Integration test completed'
        );
    }

    /**
     * Get business notifications
     */
    public function notifications(Request $request): JsonResponse
    {
        $notifications = $this->settingsService->getBusinessNotifications(
            $request->user()->business_id
        );

        return $this->successResponse($notifications);
    }

    /**
     * Update business notifications
     */
    public function updateNotifications(UpdateNotificationRequest $request): JsonResponse
    {
        $notifications = $this->settingsService->updateBusinessNotifications(
            $request->user()->business_id,
            $request->validated()
        );

        return $this->successResponse(
            $notifications,
            'Notification settings updated successfully'
        );
    }

    /**
     * Get business payment methods
     */
    public function paymentMethods(Request $request): JsonResponse
    {
        $methods = $this->settingsService->getBusinessPaymentMethods(
            $request->user()->business_id
        );

        return $this->successResponse($methods);
    }

    /**
     * Update business payment method
     */
    public function updatePaymentMethod(Request $request, string $method): JsonResponse
    {
        $request->validate([
            'enabled' => 'required|boolean',
            'settings' => 'required|array',
            'settings.*' => 'required|string',
        ]);

        $result = $this->settingsService->updateBusinessPaymentMethod(
            $request->user()->business_id,
            $method,
            $request->all()
        );

        return $this->successResponse(
            $result,
            'Payment method updated successfully'
        );
    }

    /**
     * Get business shipping methods
     */
    public function shippingMethods(Request $request): JsonResponse
    {
        $methods = $this->settingsService->getBusinessShippingMethods(
            $request->user()->business_id
        );

        return $this->successResponse($methods);
    }

    /**
     * Update business shipping method
     */
    public function updateShippingMethod(Request $request, string $method): JsonResponse
    {
        $request->validate([
            'enabled' => 'required|boolean',
            'settings' => 'required|array',
            'settings.*' => 'required|string',
        ]);

        $result = $this->settingsService->updateBusinessShippingMethod(
            $request->user()->business_id,
            $method,
            $request->all()
        );

        return $this->successResponse(
            $result,
            'Shipping method updated successfully'
        );
    }

    /**
     * Get business API keys
     */
    public function apiKeys(Request $request): JsonResponse
    {
        $keys = $this->settingsService->getBusinessApiKeys(
            $request->user()->business_id
        );

        return $this->successResponse($keys);
    }

    /**
     * Generate business API key
     */
    public function generateApiKey(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'permissions' => 'required|array',
            'permissions.*' => 'required|string',
        ]);

        $key = $this->settingsService->generateBusinessApiKey(
            $request->user()->business_id,
            $request->all()
        );

        return $this->successResponse(
            $key,
            'API key generated successfully'
        );
    }

    /**
     * Revoke business API key
     */
    public function revokeApiKey(Request $request, string $keyId): JsonResponse
    {
        $result = $this->settingsService->revokeBusinessApiKey(
            $request->user()->business_id,
            $keyId
        );

        return $this->successResponse(
            $result,
            'API key revoked successfully'
        );
    }
} 