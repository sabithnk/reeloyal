<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Business;
use App\Models\Chapter;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class AdminController extends BaseController
{
    /**
     * Get system overview statistics.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function dashboard()
    {
        try {
            $stats = [
                'users' => [
                    'total' => User::count(),
                    'active' => User::where('status', 'active')->count(),
                    'new_today' => User::whereDate('created_at', today())->count(),
                ],
                'businesses' => [
                    'total' => Business::count(),
                    'active' => Business::where('status', 'active')->count(),
                    'new_today' => Business::whereDate('created_at', today())->count(),
                ],
                'chapters' => [
                    'total' => Chapter::count(),
                    'active' => Chapter::where('status', 'active')->count(),
                    'new_today' => Chapter::whereDate('created_at', today())->count(),
                ],
                'transactions' => [
                    'total' => Transaction::count(),
                    'today' => Transaction::whereDate('created_at', today())->count(),
                    'total_amount' => Transaction::sum('amount'),
                    'today_amount' => Transaction::whereDate('created_at', today())->sum('amount'),
                ],
                'wallets' => [
                    'total' => Wallet::count(),
                    'active' => Wallet::where('status', 'active')->count(),
                    'total_balance' => Wallet::sum('balance'),
                ],
            ];

            return $this->sendResponse($stats, 'Dashboard statistics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving dashboard statistics: ' . $e->getMessage());
        }
    }

    /**
     * List all users with filtering and pagination.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function users(Request $request)
    {
        $query = User::query();

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return $this->sendResponse($users, 'Users retrieved successfully');
    }

    /**
     * Create a new user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20|unique:users',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['user', 'admin', 'super_admin'])],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ]);

        try {
            DB::beginTransaction();

            $user = User::create([
                'uuid' => Str::uuid(),
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'status' => $request->status,
            ]);

            // Create user wallet
            $user->wallets()->create([
                'uuid' => Str::uuid(),
                'type' => 'personal',
                'balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
            ]);

            DB::commit();

            return $this->sendResponse($user, 'User created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error creating user: ' . $e->getMessage());
        }
    }

    /**
     * Update user details.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'phone' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('users')->ignore($id)],
            'role' => ['sometimes', 'required', Rule::in(['user', 'admin', 'super_admin'])],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive', 'suspended'])],
        ]);

        try {
            DB::beginTransaction();

            $user->update($request->only(['name', 'email', 'phone', 'role', 'status']));

            DB::commit();

            return $this->sendResponse($user, 'User updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error updating user: ' . $e->getMessage());
        }
    }

    /**
     * Delete a user.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteUser($id)
    {
        $user = User::findOrFail($id);

        try {
            DB::beginTransaction();

            // Check if user has active businesses
            if ($user->businesses()->where('status', 'active')->exists()) {
                return $this->sendError('Cannot delete user with active businesses');
            }

            // Check if user has active wallets with balance
            if ($user->wallets()->where('status', 'active')->where('balance', '>', 0)->exists()) {
                return $this->sendError('Cannot delete user with active wallets containing balance');
            }

            $user->delete();

            DB::commit();

            return $this->sendResponse(null, 'User deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error deleting user: ' . $e->getMessage());
        }
    }

    /**
     * Get system logs.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logs(Request $request)
    {
        $query = DB::table('activity_log');

        // Apply filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $logs = $query->paginate($perPage);

        return $this->sendResponse($logs, 'System logs retrieved successfully');
    }

    /**
     * Get system settings.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function settings()
    {
        $settings = [
            'commission_rates' => [
                'level_1' => 0.05,
                'level_2' => 0.03,
                'level_3' => 0.02,
            ],
            'transaction_limits' => [
                'min_amount' => 1,
                'max_amount' => 10000,
            ],
            'system_currencies' => ['USD', 'EUR', 'GBP'],
            'maintenance_mode' => false,
        ];

        return $this->sendResponse($settings, 'System settings retrieved successfully');
    }

    /**
     * Update system settings.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'commission_rates' => 'sometimes|array',
            'commission_rates.level_1' => 'sometimes|numeric|min:0|max:1',
            'commission_rates.level_2' => 'sometimes|numeric|min:0|max:1',
            'commission_rates.level_3' => 'sometimes|numeric|min:0|max:1',
            'transaction_limits' => 'sometimes|array',
            'transaction_limits.min_amount' => 'sometimes|numeric|min:0',
            'transaction_limits.max_amount' => 'sometimes|numeric|min:0',
            'system_currencies' => 'sometimes|array',
            'maintenance_mode' => 'sometimes|boolean',
        ]);

        try {
            // Update settings in database or cache
            // Implementation depends on your settings storage method

            return $this->sendResponse(null, 'System settings updated successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error updating system settings: ' . $e->getMessage());
        }
    }
} 