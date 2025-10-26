<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessNotification;
use App\Models\BusinessStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Staff;
use App\Models\StaffRole;
use App\Models\StaffAttendance;
use App\Models\StaffSchedule;
use App\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class BusinessStaffService extends BaseService
{
    public function __construct(BusinessStaff $model)
    {
        parent::__construct($model);
    }

    /**
     * Get staff members for a business
     */
    public function getStaff(Business $business, array $filters = []): array
    {
        try {
            $query = $business->staff()
                ->with(['user', 'commissions']);

            if (isset($filters['role'])) {
                $query->byRole($filters['role']);
            }

            if (isset($filters['department'])) {
                $query->byDepartment($filters['department']);
            }

            if (isset($filters['specialization'])) {
                $query->bySpecialization($filters['specialization']);
            }

            if (isset($filters['active'])) {
                $query->where('is_active', $filters['active']);
            }

            $staff = $query->latest()->paginate($filters['per_page'] ?? 10);

            return [
                'staff' => $staff->items(),
                'pagination' => [
                    'total' => $staff->total(),
                    'per_page' => $staff->perPage(),
                    'current_page' => $staff->currentPage(),
                    'last_page' => $staff->lastPage()
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get business staff', [
                'business_id' => $business->id,
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Add a staff member
     */
    public function addStaff(Business $business, User $user, array $data): BusinessStaff
    {
        try {
            DB::beginTransaction();

            $staff = $business->staff()->create([
                'user_id' => $user->id,
                'role' => $data['role'],
                'permissions' => $data['permissions'] ?? BusinessStaff::getDefaultPermissions($data['role']),
                'position' => $data['position'] ?? null,
                'department' => $data['department'] ?? null,
                'commission_rate' => $data['commission_rate'] ?? null,
                'working_hours' => $data['working_hours'] ?? null,
                'specializations' => $data['specializations'] ?? null,
                'is_active' => true,
                'joined_at' => now()
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'staff_added',
                'title' => 'New Staff Member Added',
                'content' => "A new staff member has been added to the business.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'role' => $staff->role,
                    'added_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();

            return $staff->load(['user', 'commissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add staff member', [
                'business_id' => $business->id,
                'user_id' => $user->id,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update staff member
     */
    public function updateStaff(BusinessStaff $staff, array $data): BusinessStaff
    {
        try {
            DB::beginTransaction();

            $staff->update([
                'role' => $data['role'] ?? $staff->role,
                'permissions' => $data['permissions'] ?? $staff->permissions,
                'position' => $data['position'] ?? $staff->position,
                'department' => $data['department'] ?? $staff->department,
                'commission_rate' => $data['commission_rate'] ?? $staff->commission_rate,
                'working_hours' => $data['working_hours'] ?? $staff->working_hours,
                'specializations' => $data['specializations'] ?? $staff->specializations,
                'notes' => $data['notes'] ?? $staff->notes
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $staff->business_id,
                'type' => 'staff_updated',
                'title' => 'Staff Member Updated',
                'content' => "Staff member details have been updated.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();

            return $staff->load(['user', 'commissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update staff member', [
                'staff_id' => $staff->id,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Remove staff member
     */
    public function removeStaff(BusinessStaff $staff, string $reason = null): void
    {
        try {
            DB::beginTransaction();

            $staff->deactivate($reason);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to remove staff member', [
                'staff_id' => $staff->id,
                'reason' => $reason,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update staff permissions
     */
    public function updatePermissions(BusinessStaff $staff, array $permissions): void
    {
        try {
            $staff->permissions = $permissions;
            $staff->save();
        } catch (\Exception $e) {
            Log::error('Failed to update staff permissions', [
                'staff_id' => $staff->id,
                'permissions' => $permissions,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update working hours
     */
    public function updateWorkingHours(BusinessStaff $staff, array $workingHours): void
    {
        try {
            $staff->working_hours = $workingHours;
            $staff->save();
        } catch (\Exception $e) {
            Log::error('Failed to update working hours', [
                'staff_id' => $staff->id,
                'working_hours' => $workingHours,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update specializations
     */
    public function updateSpecializations(BusinessStaff $staff, array $specializations): void
    {
        try {
            $staff->specializations = $specializations;
            $staff->save();
        } catch (\Exception $e) {
            Log::error('Failed to update specializations', [
                'staff_id' => $staff->id,
                'specializations' => $specializations,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get staff performance metrics
     */
    public function getPerformanceMetrics(BusinessStaff $staff, $startDate = null, $endDate = null): array
    {
        try {
            return $staff->getPerformanceMetrics($startDate, $endDate);
        } catch (\Exception $e) {
            Log::error('Failed to get staff performance metrics', [
                'staff_id' => $staff->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get staff schedule
     */
    public function getSchedule(BusinessStaff $staff, $startDate, $endDate): array
    {
        try {
            $schedule = [];
            $currentDate = $startDate->copy();

            while ($currentDate <= $endDate) {
                $dayOfWeek = strtolower($currentDate->format('l'));
                $workingHours = $staff->working_hours[$dayOfWeek] ?? null;

                if ($workingHours && !$workingHours['is_off']) {
                    $schedule[] = [
                        'date' => $currentDate->format('Y-m-d'),
                        'day' => $dayOfWeek,
                        'start_time' => $workingHours['start'],
                        'end_time' => $workingHours['end']
                    ];
                }

                $currentDate->addDay();
            }

            return $schedule;
        } catch (\Exception $e) {
            Log::error('Failed to get staff schedule', [
                'staff_id' => $staff->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function deactivateStaff(BusinessStaff $staff)
    {
        try {
            DB::beginTransaction();

            $staff->update([
                'is_active' => false,
                'left_at' => now()
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $staff->business_id,
                'type' => 'staff_deactivated',
                'title' => 'Staff Member Deactivated',
                'content' => "A staff member has been deactivated.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'deactivated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $staff;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deactivating staff: ' . $e->getMessage());
            throw $e;
        }
    }

    public function reactivateStaff(BusinessStaff $staff)
    {
        try {
            DB::beginTransaction();

            $staff->update([
                'is_active' => true,
                'left_at' => null
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $staff->business_id,
                'type' => 'staff_reactivated',
                'title' => 'Staff Member Reactivated',
                'content' => "A staff member has been reactivated.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'reactivated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $staff;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error reactivating staff: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateCommission(BusinessStaff $staff, float $commissionRate)
    {
        try {
            DB::beginTransaction();

            $staff->update([
                'commission_rate' => $commissionRate
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $staff->business_id,
                'type' => 'staff_commission_updated',
                'title' => 'Staff Commission Rate Updated',
                'content' => "Staff member commission rate has been updated.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'staff_id' => $staff->id,
                    'staff_name' => $staff->user->name,
                    'new_rate' => $commissionRate,
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $staff;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating staff commission: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateLastActive(BusinessStaff $staff)
    {
        try {
            $staff->update([
                'last_active_at' => now()
            ]);
            return $staff;
        } catch (\Exception $e) {
            Log::error('Error updating staff last active: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get staff members
     */
    public function getStaffMembers(int $businessId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = Staff::where('business_id', $businessId)
            ->with(['role', 'schedule', 'attendance']);

        if (isset($filters['role'])) {
            $query->whereHas('role', function ($q) use ($filters) {
                $q->where('name', $filters['role']);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('email', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('phone', 'like', '%' . $filters['search'] . '%');
            });
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Create new staff member
     */
    public function createStaff(int $businessId, array $data): Staff
    {
        DB::beginTransaction();

        try {
            // Create staff member
            $staff = Staff::create([
                'business_id' => $businessId,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role_id' => $data['role_id'],
                'password' => Hash::make($data['password']),
                'address' => $data['address'],
                'emergency_contact' => $data['emergency_contact'],
                'joining_date' => $data['joining_date'],
                'salary' => $data['salary'],
                'status' => 'active',
            ]);

            // Create working hours
            foreach ($data['working_hours'] as $hours) {
                StaffSchedule::create([
                    'staff_id' => $staff->id,
                    'day' => $hours['day'],
                    'start_time' => $hours['start_time'],
                    'end_time' => $hours['end_time'],
                ]);
            }

            DB::commit();
            return $staff->load(['role', 'schedule']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get staff member details
     */
    public function getStaffMember(int $businessId, int $staffId): ?Staff
    {
        return Staff::where('business_id', $businessId)
            ->where('id', $staffId)
            ->with(['role', 'schedule', 'attendance'])
            ->first();
    }

    /**
     * Update staff member
     */
    public function updateStaffMember(int $businessId, int $staffId, array $data): ?Staff
    {
        $staff = Staff::where('business_id', $businessId)
            ->where('id', $staffId)
            ->first();

        if (!$staff) {
            return null;
        }

        DB::beginTransaction();

        try {
            $staff->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            if (isset($data['working_hours'])) {
                // Delete existing schedule
                $staff->schedule()->delete();

                // Create new schedule
                foreach ($data['working_hours'] as $hours) {
                    StaffSchedule::create([
                        'staff_id' => $staff->id,
                        'day' => $hours['day'],
                        'start_time' => $hours['start_time'],
                        'end_time' => $hours['end_time'],
                    ]);
                }
            }

            DB::commit();
            return $staff->fresh(['role', 'schedule']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete staff member
     */
    public function deleteStaff(int $businessId, int $staffId): array
    {
        $staff = Staff::where('business_id', $businessId)
            ->where('id', $staffId)
            ->first();

        if (!$staff) {
            return [
                'success' => false,
                'message' => 'Staff member not found',
            ];
        }

        // Check if staff has any active orders or responsibilities
        if ($this->hasActiveResponsibilities($staff)) {
            return [
                'success' => false,
                'message' => 'Cannot delete staff member with active responsibilities',
            ];
        }

        DB::beginTransaction();

        try {
            // Delete related records
            $staff->schedule()->delete();
            $staff->attendance()->delete();
            $staff->delete();

            DB::commit();
            return [
                'success' => true,
                'message' => 'Staff member deleted successfully',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get staff roles
     */
    public function getStaffRoles(int $businessId): \Illuminate\Database\Eloquent\Collection
    {
        return StaffRole::where('business_id', $businessId)
            ->with('permissions')
            ->get();
    }

    /**
     * Create staff role
     */
    public function createStaffRole(int $businessId, array $data): StaffRole
    {
        DB::beginTransaction();

        try {
            $role = StaffRole::create([
                'business_id' => $businessId,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            // Attach permissions
            $role->permissions()->attach(
                Permission::whereIn('name', $data['permissions'])->pluck('id')
            );

            DB::commit();
            return $role->load('permissions');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update staff role
     */
    public function updateStaffRole(int $businessId, int $roleId, array $data): ?StaffRole
    {
        $role = StaffRole::where('business_id', $businessId)
            ->where('id', $roleId)
            ->first();

        if (!$role) {
            return null;
        }

        DB::beginTransaction();

        try {
            $role->update(array_filter($data, function ($value) {
                return $value !== null;
            }));

            if (isset($data['permissions'])) {
                $role->permissions()->sync(
                    Permission::whereIn('name', $data['permissions'])->pluck('id')
                );
            }

            DB::commit();
            return $role->fresh('permissions');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete staff role
     */
    public function deleteStaffRole(int $businessId, int $roleId): array
    {
        $role = StaffRole::where('business_id', $businessId)
            ->where('id', $roleId)
            ->first();

        if (!$role) {
            return [
                'success' => false,
                'message' => 'Role not found',
            ];
        }

        // Check if role is assigned to any staff
        if ($role->staff()->exists()) {
            return [
                'success' => false,
                'message' => 'Cannot delete role that is assigned to staff members',
            ];
        }

        DB::beginTransaction();

        try {
            $role->permissions()->detach();
            $role->delete();

            DB::commit();
            return [
                'success' => true,
                'message' => 'Role deleted successfully',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get staff attendance
     */
    public function getStaffAttendance(
        int $businessId,
        int $staffId,
        string $startDate,
        string $endDate
    ): array {
        $attendance = StaffAttendance::where('staff_id', $staffId)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get()
            ->groupBy('date')
            ->map(function ($records) {
                return [
                    'check_in' => $records->where('type', 'check_in')->first(),
                    'check_out' => $records->where('type', 'check_out')->first(),
                ];
            });

        $schedule = StaffSchedule::where('staff_id', $staffId)->get();

        return [
            'attendance' => $attendance,
            'schedule' => $schedule,
            'summary' => $this->calculateAttendanceSummary($attendance, $schedule),
        ];
    }

    /**
     * Record staff attendance
     */
    public function recordAttendance(int $businessId, array $data): StaffAttendance
    {
        $staff = Staff::where('business_id', $businessId)
            ->where('id', $data['staff_id'])
            ->firstOrFail();

        return StaffAttendance::create([
            'staff_id' => $staff->id,
            'type' => $data['type'],
            'date' => now()->toDateString(),
            'time' => now()->toTimeString(),
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * Get staff schedule
     */
    public function getStaffSchedule(
        int $businessId,
        int $staffId,
        string $startDate,
        string $endDate
    ): array {
        $schedule = StaffSchedule::where('staff_id', $staffId)->get();
        $attendance = StaffAttendance::where('staff_id', $staffId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        return [
            'schedule' => $schedule,
            'attendance' => $attendance,
            'summary' => $this->calculateScheduleSummary($schedule, $attendance),
        ];
    }

    /**
     * Update staff schedule
     */
    public function updateStaffSchedule(
        int $businessId,
        int $staffId,
        array $workingHours
    ): array {
        $staff = Staff::where('business_id', $businessId)
            ->where('id', $staffId)
            ->firstOrFail();

        DB::beginTransaction();

        try {
            // Delete existing schedule
            $staff->schedule()->delete();

            // Create new schedule
            foreach ($workingHours as $hours) {
                StaffSchedule::create([
                    'staff_id' => $staff->id,
                    'day' => $hours['day'],
                    'start_time' => $hours['start_time'],
                    'end_time' => $hours['end_time'],
                ]);
            }

            DB::commit();
            return [
                'schedule' => $staff->schedule()->get(),
                'message' => 'Schedule updated successfully',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Check if staff has active responsibilities
     */
    private function hasActiveResponsibilities(Staff $staff): bool
    {
        // TODO: Implement checks for active orders, appointments, etc.
        return false;
    }

    /**
     * Calculate attendance summary
     */
    private function calculateAttendanceSummary($attendance, $schedule): array
    {
        // TODO: Implement attendance summary calculation
        return [
            'total_days' => 0,
            'present_days' => 0,
            'absent_days' => 0,
            'late_days' => 0,
            'early_leaves' => 0,
        ];
    }

    /**
     * Calculate schedule summary
     */
    private function calculateScheduleSummary($schedule, $attendance): array
    {
        // TODO: Implement schedule summary calculation
        return [
            'total_hours' => 0,
            'worked_hours' => 0,
            'overtime_hours' => 0,
            'compliance_rate' => 0,
        ];
    }
} 