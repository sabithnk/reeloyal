<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Api\Business\BaseController;
use App\Services\BusinessStaffService;
use App\Http\Resources\StaffResource;
use App\Http\Resources\StaffRoleResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class BusinessStaffController extends BaseController
{
    protected $staffService;

    public function __construct(BusinessStaffService $staffService)
    {
        $this->staffService = $staffService;
    }

    /**
     * Get all staff members
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'role' => 'sometimes|string',
                'status' => 'sometimes|in:active,inactive',
                'search' => 'sometimes|string',
                'per_page' => 'sometimes|integer|min:1|max:100',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $staff = $this->staffService->getStaff(
                auth()->user()->business_id,
                $request->all()
            );

            return $this->sendResponse(
                StaffResource::collection($staff),
                'Staff members retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error retrieving staff members: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff members', [], 500);
        }
    }

    /**
     * Add a new staff member
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:staff,email',
                'phone' => 'required|string|max:20',
                'role_id' => 'required|exists:staff_roles,id',
                'password' => 'required|string|min:8',
                'address' => 'required|string',
                'emergency_contact' => 'required|string',
                'joining_date' => 'required|date',
                'salary' => 'required|numeric|min:0',
                'working_hours' => 'required|array',
                'working_hours.*.day' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'working_hours.*.start_time' => 'required|date_format:H:i',
                'working_hours.*.end_time' => 'required|date_format:H:i',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $staff = $this->staffService->createStaff(
                auth()->user()->business_id,
                $request->all()
            );

            return $this->sendResponse(
                new StaffResource($staff),
                'Staff member added successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error adding staff member: ' . $e->getMessage());
            return $this->sendError('Error adding staff member', [], 500);
        }
    }

    /**
     * Get staff member details
     */
    public function show($id)
    {
        try {
            $staff = $this->staffService->getStaffMember(
                auth()->user()->business_id,
                $id
            );

            if (!$staff) {
                return $this->sendError('Staff member not found', [], 404);
            }

            return $this->sendResponse(
                new StaffResource($staff),
                'Staff member details retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error retrieving staff member details: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff member details', [], 500);
        }
    }

    /**
     * Update staff member
     */
    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:staff,email,' . $id,
                'phone' => 'sometimes|string|max:20',
                'role_id' => 'sometimes|exists:staff_roles,id',
                'address' => 'sometimes|string',
                'emergency_contact' => 'sometimes|string',
                'status' => 'sometimes|in:active,inactive',
                'salary' => 'sometimes|numeric|min:0',
                'working_hours' => 'sometimes|array',
                'working_hours.*.day' => 'required_with:working_hours|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'working_hours.*.start_time' => 'required_with:working_hours|date_format:H:i',
                'working_hours.*.end_time' => 'required_with:working_hours|date_format:H:i',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $staff = $this->staffService->updateStaff(
                auth()->user()->business_id,
                $id,
                $request->all()
            );

            if (!$staff) {
                return $this->sendError('Staff member not found', [], 404);
            }

            return $this->sendResponse(
                new StaffResource($staff),
                'Staff member updated successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error updating staff member: ' . $e->getMessage());
            return $this->sendError('Error updating staff member', [], 500);
        }
    }

    /**
     * Delete staff member
     */
    public function destroy($id)
    {
        try {
            $result = $this->staffService->deleteStaff(
                auth()->user()->business_id,
                $id
            );

            if (!$result['success']) {
                return $this->sendError($result['message'], [], 400);
            }

            return $this->sendResponse(null, 'Staff member deleted successfully');
        } catch (\Exception $e) {
            Log::error('Error deleting staff member: ' . $e->getMessage());
            return $this->sendError('Error deleting staff member', [], 500);
        }
    }

    /**
     * Get staff roles
     */
    public function getRoles()
    {
        try {
            $roles = $this->staffService->getStaffRoles(auth()->user()->business_id);

            return $this->sendResponse(
                StaffRoleResource::collection($roles),
                'Staff roles retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error retrieving staff roles: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff roles', [], 500);
        }
    }

    /**
     * Create staff role
     */
    public function createRole(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'permissions' => 'required|array',
                'permissions.*' => 'required|string|exists:permissions,name',
                'description' => 'sometimes|string',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $role = $this->staffService->createStaffRole(
                auth()->user()->business_id,
                $request->all()
            );

            return $this->sendResponse(
                new StaffRoleResource($role),
                'Staff role created successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error creating staff role: ' . $e->getMessage());
            return $this->sendError('Error creating staff role', [], 500);
        }
    }

    /**
     * Update staff role
     */
    public function updateRole(Request $request, $roleId)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'permissions' => 'sometimes|array',
                'permissions.*' => 'required|string|exists:permissions,name',
                'description' => 'sometimes|string',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $role = $this->staffService->updateStaffRole(
                auth()->user()->business_id,
                $roleId,
                $request->all()
            );

            if (!$role) {
                return $this->sendError('Staff role not found', [], 404);
            }

            return $this->sendResponse(
                new StaffRoleResource($role),
                'Staff role updated successfully'
            );
        } catch (\Exception $e) {
            Log::error('Error updating staff role: ' . $e->getMessage());
            return $this->sendError('Error updating staff role', [], 500);
        }
    }

    /**
     * Delete staff role
     */
    public function deleteRole($roleId)
    {
        try {
            $result = $this->staffService->deleteStaffRole(
                auth()->user()->business_id,
                $roleId
            );

            if (!$result['success']) {
                return $this->sendError($result['message'], [], 400);
            }

            return $this->sendResponse(null, 'Staff role deleted successfully');
        } catch (\Exception $e) {
            Log::error('Error deleting staff role: ' . $e->getMessage());
            return $this->sendError('Error deleting staff role', [], 500);
        }
    }

    /**
     * Get staff attendance
     */
    public function getAttendance(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'staff_id' => 'required|exists:staff,id',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $attendance = $this->staffService->getStaffAttendance(
                auth()->user()->business_id,
                $request->staff_id,
                $request->start_date,
                $request->end_date
            );

            return $this->sendResponse($attendance, 'Staff attendance retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving staff attendance: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff attendance', [], 500);
        }
    }

    /**
     * Record staff attendance
     */
    public function recordAttendance(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'staff_id' => 'required|exists:staff,id',
                'type' => 'required|in:check_in,check_out',
                'notes' => 'sometimes|string',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $attendance = $this->staffService->recordAttendance(
                auth()->user()->business_id,
                $request->all()
            );

            return $this->sendResponse($attendance, 'Attendance recorded successfully');
        } catch (\Exception $e) {
            Log::error('Error recording attendance: ' . $e->getMessage());
            return $this->sendError('Error recording attendance', [], 500);
        }
    }

    /**
     * Get staff schedule
     */
    public function getSchedule(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'staff_id' => 'required|exists:staff,id',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $schedule = $this->staffService->getStaffSchedule(
                auth()->user()->business_id,
                $request->staff_id,
                $request->start_date,
                $request->end_date
            );

            return $this->sendResponse($schedule, 'Staff schedule retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving staff schedule: ' . $e->getMessage());
            return $this->sendError('Error retrieving staff schedule', [], 500);
        }
    }

    /**
     * Update staff schedule
     */
    public function updateSchedule(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'staff_id' => 'required|exists:staff,id',
                'working_hours' => 'required|array',
                'working_hours.*.day' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'working_hours.*.start_time' => 'required|date_format:H:i',
                'working_hours.*.end_time' => 'required|date_format:H:i',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $schedule = $this->staffService->updateStaffSchedule(
                auth()->user()->business_id,
                $request->staff_id,
                $request->working_hours
            );

            return $this->sendResponse($schedule, 'Staff schedule updated successfully');
        } catch (\Exception $e) {
            Log::error('Error updating staff schedule: ' . $e->getMessage());
            return $this->sendError('Error updating staff schedule', [], 500);
        }
    }
} 