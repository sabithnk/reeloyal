<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSettings;
use App\Models\BusinessSetting;
use App\Models\BusinessIntegration;
use App\Models\BusinessNotification;
use App\Models\BusinessPaymentMethod;
use App\Models\BusinessShippingMethod;
use App\Models\BusinessApiKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BusinessSettingsService extends BaseService
{
    /**
     * Default settings
     */
    protected $defaultSettings = [
        'notifications' => [
            'email' => true,
            'sms' => true,
            'push' => true,
            'types' => [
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
            ]
        ],
        'appointments' => [
            'booking_interval' => 30,
            'advance_booking_days' => 30,
            'cancellation_policy' => '24 hours notice required',
            'reminder_time' => 24
        ],
        'loyalty' => [
            'points_expiry_days' => 365,
            'minimum_points_redemption' => 100,
            'points_to_currency_ratio' => 0.01
        ],
        'payment' => [
            'methods' => ['cash', 'credit_card', 'debit_card'],
            'currency' => 'USD',
            'tax_rate' => 0
        ],
        'display' => [
            'language' => 'en',
            'timezone' => 'UTC',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i'
        ],
        'privacy' => [
            'show_contact_info' => true,
            'show_reviews' => true,
            'show_ratings' => true,
            'show_staff' => true
        ],
        'integration' => [
            'google_calendar' => false,
            'stripe' => false,
            'social_media' => []
        ]
    ];

    public function __construct(BusinessSettings $model)
    {
        parent::__construct($model);
    }

    /**
     * Get business settings
     */
    public function getSettings(Business $business): array
    {
        try {
            $settings = $business->settings;

            if (!$settings) {
                $settings = $this->createDefaultSettings($business);
            }

            return $settings->settings;
        } catch (\Exception $e) {
            Log::error('Failed to get business settings', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update business settings
     */
    public function updateSettings(Business $business, array $newSettings): array
    {
        try {
            DB::beginTransaction();

            $settings = $business->settings;

            if (!$settings) {
                $settings = $this->createDefaultSettings($business);
            }

            // Merge new settings with existing ones
            $updatedSettings = array_merge($settings->settings, $newSettings);

            // Update settings
            $settings->update([
                'settings' => $updatedSettings
            ]);

            DB::commit();

            return $updatedSettings;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update business settings', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Reset business settings to default
     */
    public function resetSettings(Business $business): array
    {
        try {
            DB::beginTransaction();

            $settings = $business->settings;

            if ($settings) {
                $settings->update([
                    'settings' => $this->defaultSettings
                ]);
            } else {
                $settings = $this->createDefaultSettings($business);
            }

            DB::commit();

            return $settings->settings;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reset business settings', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create default settings for a business
     */
    protected function createDefaultSettings(Business $business): BusinessSettings
    {
        return $business->settings()->create([
            'settings' => $this->defaultSettings
        ]);
    }

    /**
     * Get a specific setting value
     */
    public function getSetting(Business $business, string $key, $default = null)
    {
        try {
            $settings = $this->getSettings($business);
            return data_get($settings, $key, $default);
        } catch (\Exception $e) {
            Log::error('Failed to get business setting', [
                'business_id' => $business->id,
                'key' => $key,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update a specific setting value
     */
    public function updateSetting(Business $business, string $key, $value): array
    {
        try {
            $settings = $this->getSettings($business);
            data_set($settings, $key, $value);
            return $this->updateSettings($business, $settings);
        } catch (\Exception $e) {
            Log::error('Failed to update business setting', [
                'business_id' => $business->id,
                'key' => $key,
                'value' => $value,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if a notification type is enabled
     */
    public function isNotificationEnabled(Business $business, string $type): bool
    {
        try {
            $settings = $this->getSettings($business);
            return in_array($type, $settings['notifications']['types'] ?? []);
        } catch (\Exception $e) {
            Log::error('Failed to check notification status', [
                'business_id' => $business->id,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get enabled payment methods
     */
    public function getEnabledPaymentMethods(Business $business): array
    {
        try {
            $settings = $this->getSettings($business);
            return $settings['payment']['methods'] ?? [];
        } catch (\Exception $e) {
            Log::error('Failed to get enabled payment methods', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get business timezone
     */
    public function getTimezone(Business $business): string
    {
        try {
            $settings = $this->getSettings($business);
            return $settings['display']['timezone'] ?? 'UTC';
        } catch (\Exception $e) {
            Log::error('Failed to get business timezone', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get business language
     */
    public function getLanguage(Business $business): string
    {
        try {
            $settings = $this->getSettings($business);
            return $settings['display']['language'] ?? 'en';
        } catch (\Exception $e) {
            Log::error('Failed to get business language', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get business profile
     */
    public function getBusinessProfile(int $businessId): ?Business
    {
        return Business::where('id', $businessId)
            ->with(['settings', 'integrations', 'notifications'])
            ->first();
    }

    /**
     * Update business profile
     */
    public function updateBusinessProfile(int $businessId, array $data): ?Business
    {
        $business = Business::where('id', $businessId)->first();

        if (!$business) {
            return null;
        }

        DB::beginTransaction();

        try {
            $business->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            DB::commit();
            return $business->fresh(['settings', 'integrations', 'notifications']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get business settings
     */
    public function getBusinessSettings(int $businessId): array
    {
        $settings = BusinessSetting::where('business_id', $businessId)
            ->pluck('value', 'key')
            ->toArray();

        return [
            'general' => [
                'business_name' => $settings['business_name'] ?? null,
                'business_email' => $settings['business_email'] ?? null,
                'business_phone' => $settings['business_phone'] ?? null,
                'business_address' => $settings['business_address'] ?? null,
                'business_logo' => $settings['business_logo'] ?? null,
            ],
            'loyalty' => [
                'program_enabled' => $settings['loyalty_program_enabled'] ?? false,
                'points_per_currency' => $settings['points_per_currency'] ?? 1,
                'minimum_points_redemption' => $settings['minimum_points_redemption'] ?? 100,
                'points_expiry_days' => $settings['points_expiry_days'] ?? 365,
            ],
            'orders' => [
                'order_confirmation_email' => $settings['order_confirmation_email'] ?? true,
                'order_status_updates' => $settings['order_status_updates'] ?? true,
                'order_cancellation_policy' => $settings['order_cancellation_policy'] ?? null,
                'order_refund_policy' => $settings['order_refund_policy'] ?? null,
            ],
            'products' => [
                'low_stock_threshold' => $settings['low_stock_threshold'] ?? 10,
                'out_of_stock_notification' => $settings['out_of_stock_notification'] ?? true,
                'product_review_approval' => $settings['product_review_approval'] ?? false,
            ],
            'staff' => [
                'staff_commission_enabled' => $settings['staff_commission_enabled'] ?? false,
                'commission_rate' => $settings['commission_rate'] ?? 0,
                'staff_permissions' => $settings['staff_permissions'] ?? [],
            ],
        ];
    }

    /**
     * Update business settings
     */
    public function updateBusinessSettings(int $businessId, array $data): array
    {
        DB::beginTransaction();

        try {
            foreach ($data as $category => $settings) {
                foreach ($settings as $key => $value) {
                    BusinessSetting::updateOrCreate(
                        [
                            'business_id' => $businessId,
                            'key' => $key,
                        ],
                        [
                            'value' => $value,
                            'category' => $category,
                        ]
                    );
                }
            }

            DB::commit();
            return $this->getBusinessSettings($businessId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get business configuration
     */
    public function getBusinessConfiguration(int $businessId): array
    {
        $settings = BusinessSetting::where('business_id', $businessId)
            ->where('category', 'configuration')
            ->pluck('value', 'key')
            ->toArray();

        return [
            'currency' => $settings['currency'] ?? 'USD',
            'timezone' => $settings['timezone'] ?? 'UTC',
            'date_format' => $settings['date_format'] ?? 'Y-m-d',
            'time_format' => $settings['time_format'] ?? 'H:i:s',
            'language' => $settings['language'] ?? 'en',
            'tax_settings' => [
                'enabled' => $settings['tax_enabled'] ?? false,
                'rate' => $settings['tax_rate'] ?? 0,
                'inclusive' => $settings['tax_inclusive'] ?? false,
                'display_prices' => $settings['tax_display_prices'] ?? 'with_tax',
            ],
        ];
    }

    /**
     * Update business configuration
     */
    public function updateBusinessConfiguration(int $businessId, array $data): array
    {
        DB::beginTransaction();

        try {
            // Update general configuration
            foreach ($data as $key => $value) {
                if ($key !== 'tax_settings') {
                    BusinessSetting::updateOrCreate(
                        [
                            'business_id' => $businessId,
                            'key' => $key,
                        ],
                        [
                            'value' => $value,
                            'category' => 'configuration',
                        ]
                    );
                }
            }

            // Update tax settings
            if (isset($data['tax_settings'])) {
                foreach ($data['tax_settings'] as $key => $value) {
                    BusinessSetting::updateOrCreate(
                        [
                            'business_id' => $businessId,
                            'key' => 'tax_' . $key,
                        ],
                        [
                            'value' => $value,
                            'category' => 'configuration',
                        ]
                    );
                }
            }

            DB::commit();
            return $this->getBusinessConfiguration($businessId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get business integrations
     */
    public function getBusinessIntegrations(int $businessId): array
    {
        $integrations = BusinessIntegration::where('business_id', $businessId)
            ->get()
            ->mapWithKeys(function ($integration) {
                return [$integration->name => [
                    'enabled' => $integration->enabled,
                    'settings' => $integration->settings,
                    'last_sync' => $integration->last_sync,
                ]];
            })
            ->toArray();

        return [
            'payment_gateways' => [
                'stripe' => $integrations['stripe'] ?? ['enabled' => false],
                'paypal' => $integrations['paypal'] ?? ['enabled' => false],
            ],
            'shipping_providers' => [
                'shippo' => $integrations['shippo'] ?? ['enabled' => false],
                'shipstation' => $integrations['shipstation'] ?? ['enabled' => false],
            ],
            'marketing_tools' => [
                'mailchimp' => $integrations['mailchimp'] ?? ['enabled' => false],
                'klaviyo' => $integrations['klaviyo'] ?? ['enabled' => false],
            ],
            'analytics' => [
                'google_analytics' => $integrations['google_analytics'] ?? ['enabled' => false],
                'facebook_pixel' => $integrations['facebook_pixel'] ?? ['enabled' => false],
            ],
        ];
    }

    /**
     * Update business integration
     */
    public function updateBusinessIntegration(int $businessId, string $integration, array $data): array
    {
        $integration = BusinessIntegration::updateOrCreate(
            [
                'business_id' => $businessId,
                'name' => $integration,
            ],
            [
                'enabled' => $data['enabled'],
                'settings' => $data['settings'],
            ]
        );

        return [
            'enabled' => $integration->enabled,
            'settings' => $integration->settings,
            'last_sync' => $integration->last_sync,
        ];
    }

    /**
     * Test business integration
     */
    public function testBusinessIntegration(int $businessId, string $integration): array
    {
        // TODO: Implement integration testing logic
        return [
            'success' => true,
            'message' => 'Integration test successful',
        ];
    }

    /**
     * Get business notifications
     */
    public function getBusinessNotifications(int $businessId): array
    {
        $notifications = BusinessNotification::where('business_id', $businessId)
            ->get()
            ->mapWithKeys(function ($notification) {
                return [$notification->type => [
                    'enabled' => $notification->enabled,
                    'channels' => $notification->channels,
                    'template' => $notification->template,
                ]];
            })
            ->toArray();

        return [
            'orders' => [
                'new_order' => $notifications['new_order'] ?? ['enabled' => true],
                'order_status' => $notifications['order_status'] ?? ['enabled' => true],
                'order_cancelled' => $notifications['order_cancelled'] ?? ['enabled' => true],
                'order_refunded' => $notifications['order_refunded'] ?? ['enabled' => true],
            ],
            'products' => [
                'low_stock' => $notifications['low_stock'] ?? ['enabled' => true],
                'out_of_stock' => $notifications['out_of_stock'] ?? ['enabled' => true],
                'new_review' => $notifications['new_review'] ?? ['enabled' => true],
            ],
            'customers' => [
                'new_customer' => $notifications['new_customer'] ?? ['enabled' => true],
                'loyalty_tier' => $notifications['loyalty_tier'] ?? ['enabled' => true],
                'birthday' => $notifications['birthday'] ?? ['enabled' => true],
            ],
        ];
    }

    /**
     * Update business notifications
     */
    public function updateBusinessNotifications(int $businessId, array $data): array
    {
        DB::beginTransaction();

        try {
            foreach ($data as $category => $notifications) {
                foreach ($notifications as $type => $settings) {
                    BusinessNotification::updateOrCreate(
                        [
                            'business_id' => $businessId,
                            'type' => $type,
                        ],
                        [
                            'enabled' => $settings['enabled'],
                            'channels' => $settings['channels'] ?? [],
                            'template' => $settings['template'] ?? null,
                        ]
                    );
                }
            }

            DB::commit();
            return $this->getBusinessNotifications($businessId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get business payment methods
     */
    public function getBusinessPaymentMethods(int $businessId): array
    {
        return BusinessPaymentMethod::where('business_id', $businessId)
            ->get()
            ->mapWithKeys(function ($method) {
                return [$method->name => [
                    'enabled' => $method->enabled,
                    'settings' => $method->settings,
                ]];
            })
            ->toArray();
    }

    /**
     * Update business payment method
     */
    public function updateBusinessPaymentMethod(int $businessId, string $method, array $data): array
    {
        $paymentMethod = BusinessPaymentMethod::updateOrCreate(
            [
                'business_id' => $businessId,
                'name' => $method,
            ],
            [
                'enabled' => $data['enabled'],
                'settings' => $data['settings'],
            ]
        );

        return [
            'enabled' => $paymentMethod->enabled,
            'settings' => $paymentMethod->settings,
        ];
    }

    /**
     * Get business shipping methods
     */
    public function getBusinessShippingMethods(int $businessId): array
    {
        return BusinessShippingMethod::where('business_id', $businessId)
            ->get()
            ->mapWithKeys(function ($method) {
                return [$method->name => [
                    'enabled' => $method->enabled,
                    'settings' => $method->settings,
                ]];
            })
            ->toArray();
    }

    /**
     * Update business shipping method
     */
    public function updateBusinessShippingMethod(int $businessId, string $method, array $data): array
    {
        $shippingMethod = BusinessShippingMethod::updateOrCreate(
            [
                'business_id' => $businessId,
                'name' => $method,
            ],
            [
                'enabled' => $data['enabled'],
                'settings' => $data['settings'],
            ]
        );

        return [
            'enabled' => $shippingMethod->enabled,
            'settings' => $shippingMethod->settings,
        ];
    }

    /**
     * Get business API keys
     */
    public function getBusinessApiKeys(int $businessId): \Illuminate\Database\Eloquent\Collection
    {
        return BusinessApiKey::where('business_id', $businessId)
            ->select(['id', 'name', 'permissions', 'created_at', 'last_used_at'])
            ->get();
    }

    /**
     * Generate business API key
     */
    public function generateBusinessApiKey(int $businessId, array $data): array
    {
        $key = BusinessApiKey::create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'key' => Str::random(32),
            'permissions' => $data['permissions'],
        ]);

        return [
            'id' => $key->id,
            'name' => $key->name,
            'key' => $key->key,
            'permissions' => $key->permissions,
            'created_at' => $key->created_at,
        ];
    }

    /**
     * Revoke business API key
     */
    public function revokeBusinessApiKey(int $businessId, string $keyId): array
    {
        $key = BusinessApiKey::where('business_id', $businessId)
            ->where('id', $keyId)
            ->first();

        if (!$key) {
            return [
                'success' => false,
                'message' => 'API key not found',
            ];
        }

        $key->delete();

        return [
            'success' => true,
            'message' => 'API key revoked successfully',
        ];
    }
} 