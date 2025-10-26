<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRules;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseController
{
    public function register(Request $request)
    {
        try {
            $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => ['required', 'confirmed', PasswordRules::defaults()],
                'phone' => 'required|string|max:20',
                'date_of_birth' => 'required|date',
                'gender' => 'required|in:male,female,other',
            ]);

            $user = User::create([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'email_verification_token' => Str::random(60),
            ]);

            // Send verification email
            $user->sendEmailVerificationNotification();

            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->sendResponse([
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ], 'User registered successfully. Please verify your email.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error registering user: ' . $e->getMessage());
        }
    }

    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|string|email',
                'password' => 'required|string',
                'device_name' => 'required|string',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }

            if (!$user->hasVerifiedEmail()) {
                return $this->sendError('Please verify your email address.', [], 403);
            }

            // Revoke existing tokens for this device
            $user->tokens()->where('name', $request->device_name)->delete();

            $token = $user->createToken($request->device_name)->plainTextToken;

            return $this->sendResponse([
                'user' => $user,
                'access_token' => $token,
                'token_type' => 'Bearer',
            ], 'Login successful.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error logging in: ' . $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return $this->sendResponse(null, 'Successfully logged out.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error logging out: ' . $e->getMessage());
        }
    }

    public function me(Request $request)
    {
        try {
            return $this->sendResponse($request->user(), 'User profile retrieved successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving user profile: ' . $e->getMessage());
        }
    }

    public function refresh(Request $request)
    {
        try {
            $user = $request->user();
            $user->tokens()->delete();
            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->sendResponse([
                'access_token' => $token,
                'token_type' => 'Bearer',
            ], 'Token refreshed successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error refreshing token: ' . $e->getMessage());
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $request->validate([
                'current_password' => 'required|string',
                'password' => ['required', 'confirmed', PasswordRules::defaults()],
            ]);

            $user = $request->user();

            if (!Hash::check($request->current_password, $user->password)) {
                return $this->sendError('Current password is incorrect.');
            }

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return $this->sendResponse(null, 'Password changed successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error changing password: ' . $e->getMessage());
        }
    }

    public function forgotPassword(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
            ]);

            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                return $this->sendResponse(null, 'Password reset link sent to your email.');
            }

            return $this->sendError('Unable to send password reset link.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error sending password reset link: ' . $e->getMessage());
        }
    }

    public function resetPassword(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
                'password' => ['required', 'confirmed', PasswordRules::defaults()],
            ]);

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                    ])->save();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return $this->sendResponse(null, 'Password reset successfully.');
            }

            return $this->sendError('Unable to reset password.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error resetting password: ' . $e->getMessage());
        }
    }

    public function verifyEmail(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required|string',
            ]);

            $user = User::where('email_verification_token', $request->token)->first();

            if (!$user) {
                return $this->sendError('Invalid verification token.');
            }

            $user->markEmailAsVerified();
            $user->email_verification_token = null;
            $user->save();

            return $this->sendResponse(null, 'Email verified successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error verifying email: ' . $e->getMessage());
        }
    }

    public function resendVerification(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return $this->sendError('User not found.');
            }

            if ($user->hasVerifiedEmail()) {
                return $this->sendError('Email already verified.');
            }

            $user->sendEmailVerificationNotification();

            return $this->sendResponse(null, 'Verification email sent successfully.');
        } catch (\Exception $e) {
            return $this->sendServerError('Error sending verification email: ' . $e->getMessage());
        }
    }
} 