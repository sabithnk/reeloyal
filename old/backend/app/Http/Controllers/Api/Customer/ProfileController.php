<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends BaseController
{
    public function show(Request $request)
    {
        try {
            $user = $request->user()->load([
                'addresses',
                'paymentMethods',
                'wishlist',
                'cart',
                'orders' => function ($query) {
                    $query->latest()->take(5);
                },
                'reviews' => function ($query) {
                    $query->latest()->take(5);
                },
            ]);

            return $this->sendResponse($user, 'Profile retrieved successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving profile: ' . $e->getMessage());
        }
    }

    public function update(Request $request)
    {
        try {
            $user = $request->user();

            $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users')->ignore($user->id),
                ],
                'phone' => 'required|string|max:20',
                'date_of_birth' => 'required|date',
                'gender' => 'required|in:male,female,other',
                'preferences' => 'nullable|array',
                'preferences.notifications' => 'nullable|boolean',
                'preferences.marketing' => 'nullable|boolean',
                'preferences.newsletter' => 'nullable|boolean',
            ]);

            $user->update([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'preferences' => $request->preferences,
            ]);

            return $this->sendResponse($user, 'Profile updated successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating profile: ' . $e->getMessage());
        }
    }

    public function updatePassword(Request $request)
    {
        try {
            $request->validate([
                'current_password' => 'required|current_password',
                'new_password' => 'required|string|min:8|confirmed',
            ]);

            $user = Auth::user();
            $user->update([
                'password' => Hash::make($request->new_password),
            ]);

            return $this->sendResponse(
                null,
                'Password updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating password: ' . $e->getMessage());
        }
    }

    public function updateAvatar(Request $request)
    {
        try {
            $request->validate([
                'avatar' => 'required|image|max:2048', // Max 2MB
            ]);

            $user = $request->user();

            // Delete old avatar
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            // Upload new avatar
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->update(['avatar_path' => $path]);

            return $this->sendResponse([
                'avatar_url' => $user->avatar_url,
            ], 'Avatar updated successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating avatar: ' . $e->getMessage());
        }
    }

    public function removeAvatar(Request $request)
    {
        try {
            $user = $request->user();

            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
                $user->update(['avatar_path' => null]);
            }

            return $this->sendResponse(null, 'Avatar removed successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error removing avatar: ' . $e->getMessage());
        }
    }

    public function updatePreferences(Request $request)
    {
        try {
            $request->validate([
                'preferences' => 'required|array',
                'preferences.notifications' => 'required|boolean',
                'preferences.marketing' => 'required|boolean',
                'preferences.newsletter' => 'required|boolean',
            ]);

            $user = $request->user();
            $user->update(['preferences' => $request->preferences]);

            return $this->sendResponse($user->preferences, 'Preferences updated successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating preferences: ' . $e->getMessage());
        }
    }

    public function updateLanguage(Request $request)
    {
        try {
            $request->validate([
                'language' => 'required|string|in:en,es,fr,de,it,pt,ru,zh,ja,ko',
            ]);

            $user = $request->user();
            $user->update(['language' => $request->language]);

            return $this->sendResponse([
                'language' => $user->language,
            ], 'Language updated successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating language: ' . $e->getMessage());
        }
    }

    public function updateCurrency(Request $request)
    {
        try {
            $request->validate([
                'currency' => 'required|string|in:USD,EUR,GBP,JPY,AUD,CAD,CHF,CNY,INR,BRL',
            ]);

            $user = $request->user();
            $user->update(['currency' => $request->currency]);

            return $this->sendResponse([
                'currency' => $user->currency,
            ], 'Currency updated successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating currency: ' . $e->getMessage());
        }
    }

    public function deleteAccount(Request $request)
    {
        try {
            $request->validate([
                'password' => 'required|string',
            ]);

            $user = $request->user();

            if (!Hash::check($request->password, $user->password)) {
                return $this->sendError('Password is incorrect.');
            }

            // Delete user's data
            $user->addresses()->delete();
            $user->paymentMethods()->delete();
            $user->wishlist()->delete();
            $user->cart()->delete();
            $user->orders()->delete();
            $user->reviews()->delete();
            $user->tokens()->delete();

            // Delete avatar
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            // Delete user
            $user->delete();

            return $this->sendResponse(null, 'Account deleted successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting account: ' . $e->getMessage());
        }
    }
} 