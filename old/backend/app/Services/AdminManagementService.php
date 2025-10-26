<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminManagementService
{
    private AuditLogService $auditLogService;

    public function __construct(AuditLogService $auditLogService)
    {
        $this->auditLogService = $auditLogService;
    }

    public function createRole(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'is_system' => $data['is_system'] ?? false,
                'data_scope' => $data['data_scope'] ?? 'all',
                'data_scope_ids' => $data['data_scope_ids'] ?? null,
                'created_by' => auth()->id()
            ]);

            if (isset($data['permissions'])) {
                $role->permissions()->attach($data['permissions']);
            }

            $this->auditLogService->logModelChange(
                $role,
                'create',
                null,
                $data
            );
            
            return $role;
        });
    }

    public function updateRole(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            $oldValues = $role->toArray();
            
            $role->update([
                'name' => $data['name'] ?? $role->name,
                'description' => $data['description'] ?? $role->description,
                'data_scope' => $data['data_scope'] ?? $role->data_scope,
                'data_scope_ids' => $data['data_scope_ids'] ?? $role->data_scope_ids,
                'updated_by' => auth()->id()
            ]);

            if (isset($data['permissions'])) {
                $role->permissions()->sync($data['permissions']);
            }

            $this->auditLogService->logModelChange(
                $role,
                'update',
                $oldValues,
                $role->toArray()
            );
            
            return $role;
        });
    }

    public function deleteRole(Role $role): bool
    {
        if ($role->is_system) {
            throw new \Exception('System roles cannot be deleted');
        }

        return DB::transaction(function () use ($role) {
            $oldValues = $role->toArray();
            $deleted = $role->delete();
            
            if ($deleted) {
                $this->auditLogService->logModelChange(
                    $role,
                    'delete',
                    $oldValues,
                    null
                );
            }
            
            return $deleted;
        });
    }

    public function assignRole(User $user, Role $role): void
    {
        DB::transaction(function () use ($user, $role) {
            $user->roles()->syncWithoutDetaching([$role->id]);
            
            $this->auditLogService->log(
                'assign_role',
                'users',
                $user,
                null,
                ['role_id' => $role->id]
            );
        });
    }

    public function removeRole(User $user, Role $role): void
    {
        DB::transaction(function () use ($user, $role) {
            $user->roles()->detach($role->id);
            
            $this->auditLogService->log(
                'remove_role',
                'users',
                $user,
                ['role_id' => $role->id],
                null
            );
        });
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return $user->roles()
            ->where('is_active', true)
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('slug', $permission);
            })
            ->exists();
    }

    public function getDataScope(User $user): array
    {
        $roles = $user->roles()->where('is_active', true)->get();
        
        $scope = [
            'type' => 'all',
            'ids' => []
        ];

        foreach ($roles as $role) {
            if ($role->data_scope === 'all') {
                return ['type' => 'all', 'ids' => []];
            }

            if ($role->data_scope !== $scope['type']) {
                $scope['type'] = $role->data_scope;
                $scope['ids'] = $role->data_scope_ids;
            } else {
                $scope['ids'] = array_merge($scope['ids'], $role->data_scope_ids);
            }
        }

        return $scope;
    }

    public function createPermission(array $data): Permission
    {
        return DB::transaction(function () use ($data) {
            $permission = Permission::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'module' => $data['module'],
                'action' => $data['action'],
                'is_system' => $data['is_system'] ?? false,
                'created_by' => auth()->id()
            ]);

            $this->auditLogService->logModelChange(
                $permission,
                'create',
                null,
                $data
            );

            return $permission;
        });
    }

    public function updatePermission(Permission $permission, array $data): Permission
    {
        return DB::transaction(function () use ($permission, $data) {
            $oldValues = $permission->toArray();
            
            $permission->update([
                'name' => $data['name'] ?? $permission->name,
                'description' => $data['description'] ?? $permission->description,
                'updated_by' => auth()->id()
            ]);

            $this->auditLogService->logModelChange(
                $permission,
                'update',
                $oldValues,
                $permission->toArray()
            );

            return $permission;
        });
    }

    public function deletePermission(Permission $permission): bool
    {
        if ($permission->is_system) {
            throw new \Exception('System permissions cannot be deleted');
        }

        return DB::transaction(function () use ($permission) {
            $oldValues = $permission->toArray();
            $deleted = $permission->delete();
            
            if ($deleted) {
                $this->auditLogService->logModelChange(
                    $permission,
                    'delete',
                    $oldValues,
                    null
                );
            }
            
            return $deleted;
        });
    }
} 