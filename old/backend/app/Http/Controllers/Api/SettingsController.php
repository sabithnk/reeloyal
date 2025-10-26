<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

class SettingsController extends BaseController
{
    /**
     * Get all system settings.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $settings = [
                'general' => $this->getGeneralSettings(),
                'business' => $this->getBusinessSettings(),
                'chapter' => $this->getChapterSettings(),
                'transaction' => $this->getTransactionSettings(),
                'notification' => $this->getNotificationSettings(),
                'referral' => $this->getReferralSettings(),
            ];

            return $this->sendResponse($settings, 'Settings retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving settings: ' . $e->getMessage());
        }
    }

    /**
     * Update system settings.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.general' => 'sometimes|array',
            'settings.business' => 'sometimes|array',
            'settings.chapter' => 'sometimes|array',
            'settings.transaction' => 'sometimes|array',
            'settings.notification' => 'sometimes|array',
            'settings.referral' => 'sometimes|array',
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->settings as $category => $settings) {
                $method = 'update' . ucfirst($category) . 'Settings';
                if (method_exists($this, $method)) {
                    $this->$method($settings);
                }
            }

            // Clear settings cache
            Cache::forget('system_settings');

            DB::commit();

            return $this->sendResponse(null, 'Settings updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error updating settings: ' . $e->getMessage());
        }
    }

    /**
     * Get general settings.
     *
     * @return array
     */
    private function getGeneralSettings()
    {
        return [
            'site_name' => Config::get('app.name'),
            'site_description' => Config::get('app.description'),
            'maintenance_mode' => Config::get('app.maintenance_mode', false),
            'default_currency' => Config::get('app.default_currency', 'USD'),
            'supported_currencies' => Config::get('app.supported_currencies', ['USD']),
            'timezone' => Config::get('app.timezone', 'UTC'),
            'date_format' => Config::get('app.date_format', 'Y-m-d'),
            'time_format' => Config::get('app.time_format', 'H:i:s'),
        ];
    }

    /**
     * Get business settings.
     *
     * @return array
     */
    private function getBusinessSettings()
    {
        return [
            'registration_enabled' => Config::get('business.registration_enabled', true),
            'verification_required' => Config::get('business.verification_required', true),
            'max_businesses_per_user' => Config::get('business.max_per_user', 5),
            'min_business_balance' => Config::get('business.min_balance', 0),
            'business_categories' => Config::get('business.categories', []),
            'business_statuses' => Config::get('business.statuses', ['active', 'inactive', 'suspended']),
        ];
    }

    /**
     * Get chapter settings.
     *
     * @return array
     */
    private function getChapterSettings()
    {
        return [
            'creation_enabled' => Config::get('chapter.creation_enabled', true),
            'min_members' => Config::get('chapter.min_members', 5),
            'max_members' => Config::get('chapter.max_members', 100),
            'member_roles' => Config::get('chapter.roles', ['member', 'leader', 'admin']),
            'chapter_statuses' => Config::get('chapter.statuses', ['active', 'inactive', 'suspended']),
            'meeting_frequency' => Config::get('chapter.meeting_frequency', 'monthly'),
        ];
    }

    /**
     * Get transaction settings.
     *
     * @return array
     */
    private function getTransactionSettings()
    {
        return [
            'min_amount' => Config::get('transaction.min_amount', 1),
            'max_amount' => Config::get('transaction.max_amount', 10000),
            'transaction_fee' => Config::get('transaction.fee', 0),
            'transaction_types' => Config::get('transaction.types', ['credit', 'debit']),
            'transaction_statuses' => Config::get('transaction.statuses', ['pending', 'completed', 'failed', 'reversed']),
            'auto_approval_limit' => Config::get('transaction.auto_approval_limit', 1000),
        ];
    }

    /**
     * Get notification settings.
     *
     * @return array
     */
    private function getNotificationSettings()
    {
        return [
            'email_notifications' => Config::get('notification.email_enabled', true),
            'sms_notifications' => Config::get('notification.sms_enabled', false),
            'push_notifications' => Config::get('notification.push_enabled', true),
            'notification_channels' => Config::get('notification.channels', ['email', 'sms', 'push']),
            'notification_events' => Config::get('notification.events', [
                'user_registration',
                'business_creation',
                'chapter_creation',
                'transaction_completed',
                'referral_commission',
            ]),
        ];
    }

    /**
     * Get referral settings.
     *
     * @return array
     */
    private function getReferralSettings()
    {
        return [
            'referral_enabled' => Config::get('referral.enabled', true),
            'max_levels' => Config::get('referral.max_levels', 3),
            'commission_rates' => Config::get('referral.commission_rates', [
                1 => 0.05, // 5% for level 1
                2 => 0.03, // 3% for level 2
                3 => 0.02, // 2% for level 3
            ]),
            'min_commission' => Config::get('referral.min_commission', 1),
            'referral_statuses' => Config::get('referral.statuses', ['active', 'inactive']),
        ];
    }

    /**
     * Update general settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateGeneralSettings($settings)
    {
        $this->updateConfig('app', [
            'name' => $settings['site_name'] ?? null,
            'description' => $settings['site_description'] ?? null,
            'maintenance_mode' => $settings['maintenance_mode'] ?? null,
            'default_currency' => $settings['default_currency'] ?? null,
            'supported_currencies' => $settings['supported_currencies'] ?? null,
            'timezone' => $settings['timezone'] ?? null,
            'date_format' => $settings['date_format'] ?? null,
            'time_format' => $settings['time_format'] ?? null,
        ]);
    }

    /**
     * Update business settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateBusinessSettings($settings)
    {
        $this->updateConfig('business', [
            'registration_enabled' => $settings['registration_enabled'] ?? null,
            'verification_required' => $settings['verification_required'] ?? null,
            'max_per_user' => $settings['max_businesses_per_user'] ?? null,
            'min_balance' => $settings['min_business_balance'] ?? null,
            'categories' => $settings['business_categories'] ?? null,
            'statuses' => $settings['business_statuses'] ?? null,
        ]);
    }

    /**
     * Update chapter settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateChapterSettings($settings)
    {
        $this->updateConfig('chapter', [
            'creation_enabled' => $settings['creation_enabled'] ?? null,
            'min_members' => $settings['min_members'] ?? null,
            'max_members' => $settings['max_members'] ?? null,
            'roles' => $settings['member_roles'] ?? null,
            'statuses' => $settings['chapter_statuses'] ?? null,
            'meeting_frequency' => $settings['meeting_frequency'] ?? null,
        ]);
    }

    /**
     * Update transaction settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateTransactionSettings($settings)
    {
        $this->updateConfig('transaction', [
            'min_amount' => $settings['min_amount'] ?? null,
            'max_amount' => $settings['max_amount'] ?? null,
            'fee' => $settings['transaction_fee'] ?? null,
            'types' => $settings['transaction_types'] ?? null,
            'statuses' => $settings['transaction_statuses'] ?? null,
            'auto_approval_limit' => $settings['auto_approval_limit'] ?? null,
        ]);
    }

    /**
     * Update notification settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateNotificationSettings($settings)
    {
        $this->updateConfig('notification', [
            'email_enabled' => $settings['email_notifications'] ?? null,
            'sms_enabled' => $settings['sms_notifications'] ?? null,
            'push_enabled' => $settings['push_notifications'] ?? null,
            'channels' => $settings['notification_channels'] ?? null,
            'events' => $settings['notification_events'] ?? null,
        ]);
    }

    /**
     * Update referral settings.
     *
     * @param  array  $settings
     * @return void
     */
    private function updateReferralSettings($settings)
    {
        $this->updateConfig('referral', [
            'enabled' => $settings['referral_enabled'] ?? null,
            'max_levels' => $settings['max_levels'] ?? null,
            'commission_rates' => $settings['commission_rates'] ?? null,
            'min_commission' => $settings['min_commission'] ?? null,
            'statuses' => $settings['referral_statuses'] ?? null,
        ]);
    }

    /**
     * Update configuration values.
     *
     * @param  string  $key
     * @param  array  $values
     * @return void
     */
    private function updateConfig($key, $values)
    {
        foreach ($values as $name => $value) {
            if ($value !== null) {
                Config::set("{$key}.{$name}", $value);
            }
        }
    }
} 