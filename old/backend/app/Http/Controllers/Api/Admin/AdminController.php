<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminManagementService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private AdminManagementService $adminService;
    private AuditLogService $auditLogService;

    public function __construct(
        AdminManagementService $adminService,
        AuditLogService $auditLogService
    ) {
        $this->adminService = $adminService;
        $this->auditLogService = $auditLogService;
    }

    public function getDashboardStats(): JsonResponse
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_businesses' => Business::count(),
            'active_businesses' => Business::where('is_active', true)->count(),
            'total_chapters' => Chapter::count(),
            'active_chapters' => Chapter::where('is_active', true)->count(),
            'total_regions' => Region::count(),
            'recent_activities' => $this->auditLogService->getLogs(
                null,
                null,
                null,
                null,
                null,
                now()->subDays(7),
                now(),
                10
            )
        ];

        return response()->json($stats);
    }

    public function getUsers(Request $request): JsonResponse
    {
        $query = User::query();

        // Apply filters
        if ($request->has('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('slug', $request->role);
            });
        }

        if ($request->has('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->has('chapter_id')) {
            $query->where('chapter_id', $request->chapter_id);
        }

        if ($request->has('business_id')) {
            $query->where('business_id', $request->business_id);
        }

        $users = $query->with('roles')->paginate($request->get('per_page', 20));

        return response()->json($users);
    }

    public function getUserDetails(User $user): JsonResponse
    {
        $user->load(['roles', 'roles.permissions', 'business', 'chapter']);
        
        return response()->json($user);
    }

    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role_id' => ['required', 'exists:roles,id']
        ]);

        DB::transaction(function () use ($request, $user) {
            $oldRole = $user->roles->first();
            $newRole = Role::findOrFail($request->role_id);

            if ($oldRole) {
                $this->adminService->removeRole($user, $oldRole);
            }

            $this->adminService->assignRole($user, $newRole);
        });

        return response()->json(['message' => 'User role updated successfully']);
    }

    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:active,suspended,deactivated']
        ]);

        $user->update([
            'is_active' => $request->status === 'active',
            'status' => $request->status
        ]);

        $this->auditLogService->logModelChange(
            $user,
            'update_status',
            ['status' => $user->getOriginal('status')],
            ['status' => $request->status]
        );

        return response()->json(['message' => 'User status updated successfully']);
    }

    public function impersonateUser(User $user): JsonResponse
    {
        if (!$user->is_active) {
            return response()->json(['message' => 'Cannot impersonate inactive user'], 403);
        }

        $impersonator = auth()->user();
        $token = $user->createToken('impersonation-token')->plainTextToken;

        $this->auditLogService->log(
            'impersonate',
            'users',
            $user,
            null,
            ['impersonator_id' => $impersonator->id]
        );

        return response()->json([
            'token' => $token,
            'user' => $user,
            'impersonator' => $impersonator
        ]);
    }

    public function getRoles(): JsonResponse
    {
        $roles = Role::with('permissions')->get();
        return response()->json($roles);
    }

    public function getPermissions(): JsonResponse
    {
        $permissions = Permission::all();
        return response()->json($permissions);
    }

    public function createRole(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:roles'],
            'description' => ['nullable', 'string'],
            'is_system' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,id'],
            'data_scope' => ['required', 'in:all,country,region,chapter'],
            'data_scope_ids' => ['nullable', 'array']
        ]);

        $role = $this->adminService->createRole($request->all());

        return response()->json($role, 201);
    }

    public function updateRole(Request $request, Role $role): JsonResponse
    {
        $request->validate([
            'name' => ['string', 'max:255'],
            'slug' => ['string', 'max:255', Rule::unique('roles')->ignore($role->id)],
            'description' => ['nullable', 'string'],
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,id'],
            'data_scope' => ['in:all,country,region,chapter'],
            'data_scope_ids' => ['nullable', 'array']
        ]);

        $role = $this->adminService->updateRole($role, $request->all());

        return response()->json($role);
    }

    public function deleteRole(Role $role): JsonResponse
    {
        $this->adminService->deleteRole($role);

        return response()->json(['message' => 'Role deleted successfully']);
    }

    public function getAuditLogs(Request $request): JsonResponse
    {
        $logs = $this->auditLogService->getLogs(
            $request->get('module'),
            $request->get('action'),
            $request->get('entity_type'),
            $request->get('entity_id'),
            $request->get('user_id'),
            $request->get('start_date'),
            $request->get('end_date'),
            $request->get('per_page', 20)
        );

        return response()->json($logs);
    }
} 