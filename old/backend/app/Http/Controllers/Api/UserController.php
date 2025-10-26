<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
        $this->middleware('auth:api');
    }

    public function profile()
    {
        $user = auth()->user();
        return response()->json([
            'user' => $user->load(['business', 'wallet', 'chapters'])
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:20',
            'email' => 'sometimes|email|unique:users,email,' . auth()->id(),
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $this->userService->update(auth()->user(), $request->all());

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }

    public function updateSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'notification_preferences' => 'sometimes|array',
            'privacy_settings' => 'sometimes|array',
            'language' => 'sometimes|string|in:en,es,fr',
            'timezone' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $this->userService->updateSettings(auth()->user(), $request->all());

        return response()->json([
            'message' => 'Settings updated successfully',
            'settings' => $user->settings
        ]);
    }

    public function getReferrals()
    {
        $referrals = $this->userService->getReferrals(auth()->user());
        return response()->json(['referrals' => $referrals]);
    }

    public function getReferralTree()
    {
        $tree = $this->userService->getReferralTree(auth()->user());
        return response()->json(['tree' => $tree]);
    }

    public function getChapterMemberships()
    {
        $memberships = $this->userService->getChapterMemberships(auth()->user());
        return response()->json(['memberships' => $memberships]);
    }

    public function getWallet()
    {
        $wallet = $this->userService->getWallet(auth()->user());
        return response()->json(['wallet' => $wallet]);
    }

    public function getTransactions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|string|in:credit,debit,transfer',
            'status' => 'sometimes|string|in:pending,completed,failed',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $transactions = $this->userService->getTransactions(auth()->user(), $request->all());
        return response()->json(['transactions' => $transactions]);
    }
} 