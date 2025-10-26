<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\User;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends BaseController
{
    public function getSettings()
    {
        try {
            $user = auth()->user();
            
            $settings = [
                'profile' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar' => $user->avatar,
                    'bio' => $user->bio,
                    'language' => $user->language,
                    'timezone' => $user->timezone
                ],
                'notifications' => $user->notificationPreferences,
                'privacy' => [
                    'profile_visibility' => $user->profile_visibility,
                    'show_online_status' => $user->show_online_status,
                    'show_activity_status' => $user->show_activity_status,
                    'allow_messages' => $user->allow_messages,
                    'allow_following' => $user->allow_following
                ],
                'security' => [
                    'two_factor_enabled' => $user->two_factor_enabled,
                    'login_notifications' => $user->login_notifications,
                    'session_timeout' => $user->session_timeout
                ],
                'preferences' => [
                    'currency' => $user->currency,
                    'measurement_unit' => $user->measurement_unit,
                    'theme' => $user->theme,
                    'email_frequency' => $user->email_frequency
                ]
            ];

            return $this->sendResponse(
                $settings,
                'Settings retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving settings: ' . $e->getMessage());
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'phone' => 'sometimes|string|max:20',
                'bio' => 'sometimes|string|max:1000',
                'language' => ['sometimes', 'string', Rule::in(['en', 'es', 'fr', 'de', 'ar'])],
                'timezone' => 'sometimes|string|timezone',
                'avatar' => 'sometimes|image|max:2048'
            ]);

            if ($request->hasFile('avatar')) {
                if ($user->avatar) {
                    Storage::delete($user->avatar);
                }
                $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
            }

            $user->update($validated);

            return $this->sendResponse(
                $user->fresh(),
                'Profile updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating profile: ' . $e->getMessage());
        }
    }

    public function updateNotificationPreferences(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'email_notifications' => 'boolean',
                'push_notifications' => 'boolean',
                'sms_notifications' => 'boolean',
                'marketing_emails' => 'boolean',
                'order_updates' => 'boolean',
                'promotional_offers' => 'boolean',
                'security_alerts' => 'boolean',
                'social_mentions' => 'boolean'
            ]);

            $user->notificationPreferences()->update($validated);

            return $this->sendResponse(
                $user->notificationPreferences,
                'Notification preferences updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating notification preferences: ' . $e->getMessage());
        }
    }

    public function updatePrivacySettings(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'profile_visibility' => ['required', 'string', Rule::in(['public', 'private', 'connections'])],
                'show_online_status' => 'boolean',
                'show_activity_status' => 'boolean',
                'allow_messages' => ['required', 'string', Rule::in(['everyone', 'connections', 'none'])],
                'allow_following' => 'boolean'
            ]);

            $user->update($validated);

            return $this->sendResponse(
                $user->fresh(),
                'Privacy settings updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating privacy settings: ' . $e->getMessage());
        }
    }

    public function updateSecuritySettings(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'current_password' => 'required_with:new_password|current_password',
                'new_password' => 'sometimes|string|min:8|confirmed',
                'two_factor_enabled' => 'boolean',
                'login_notifications' => 'boolean',
                'session_timeout' => ['sometimes', 'integer', Rule::in([15, 30, 60, 120])]
            ]);

            if (isset($validated['new_password'])) {
                $validated['password'] = Hash::make($validated['new_password']);
                unset($validated['new_password'], $validated['current_password']);
            }

            $user->update($validated);

            return $this->sendResponse(
                $user->fresh(),
                'Security settings updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating security settings: ' . $e->getMessage());
        }
    }

    public function updatePreferences(Request $request)
    {
        try {
            $user = auth()->user();
            
            $validated = $request->validate([
                'currency' => ['sometimes', 'string', Rule::in(['USD', 'EUR', 'GBP', 'AED'])],
                'measurement_unit' => ['sometimes', 'string', Rule::in(['metric', 'imperial'])],
                'theme' => ['sometimes', 'string', Rule::in(['light', 'dark', 'system'])],
                'email_frequency' => ['sometimes', 'string', Rule::in(['daily', 'weekly', 'monthly', 'none'])]
            ]);

            $user->update($validated);

            return $this->sendResponse(
                $user->fresh(),
                'Preferences updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating preferences: ' . $e->getMessage());
        }
    }

    public function deleteAccount(Request $request)
    {
        try {
            $user = auth()->user();
            
            $request->validate([
                'password' => 'required|current_password',
                'reason' => 'required|string|max:500'
            ]);

            // Log the account deletion reason
            activity()
                ->performedOn($user)
                ->withProperties(['reason' => $request->reason])
                ->log('Account deleted');

            // Soft delete the user
            $user->delete();

            return $this->sendResponse(
                null,
                'Account deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting account: ' . $e->getMessage());
        }
    }

    public function exportData()
    {
        try {
            $user = auth()->user();
            
            $data = [
                'profile' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'created_at' => $user->created_at
                ],
                'orders' => $user->orders()->with('items')->get(),
                'reviews' => $user->reviews()->with('product')->get(),
                'posts' => $user->posts()->with(['media', 'likes', 'comments'])->get(),
                'campaigns' => $user->campaigns()->with(['brand', 'submissions'])->get(),
                'earnings' => $user->earnings()->get(),
                'notification_preferences' => $user->notificationPreferences,
                'settings' => [
                    'privacy' => [
                        'profile_visibility' => $user->profile_visibility,
                        'show_online_status' => $user->show_online_status,
                        'show_activity_status' => $user->show_activity_status,
                        'allow_messages' => $user->allow_messages,
                        'allow_following' => $user->allow_following
                    ],
                    'preferences' => [
                        'currency' => $user->currency,
                        'measurement_unit' => $user->measurement_unit,
                        'theme' => $user->theme,
                        'email_frequency' => $user->email_frequency
                    ]
                ]
            ];

            // Generate and store the export file
            $filename = 'user_data_' . $user->id . '_' . now()->format('Y-m-d_His') . '.json';
            Storage::put('exports/' . $filename, json_encode($data, JSON_PRETTY_PRINT));

            return $this->sendResponse(
                ['download_url' => Storage::url('exports/' . $filename)],
                'Data exported successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error exporting data: ' . $e->getMessage());
        }
    }
} 