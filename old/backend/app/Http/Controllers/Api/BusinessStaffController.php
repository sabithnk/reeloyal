<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Http\Requests\UpdateStaffPermissionsRequest;
use App\Http\Resources\BusinessStaffResource;
use App\Models\Business;
use App\Models\BusinessStaff;
use App\Services\BusinessStaffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class BusinessStaffController extends Controller
{
    protected $staffService;

    public function __construct(BusinessStaffService $staffService)
    {
        $this->staffService = $staffService;
    }

    /**
     * Get list of staff members
     */
    public function index(Request $request, Business $business)
    {
        $query = $business->staff()
            ->with(['user', 'permissions']);

        // Apply filters
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $staff = $query->paginate($request->get('per_page', 15));

        return BusinessStaffResource::collection($staff);
    }

    /**
     * Create a new staff member
     */
    public function store(Request $request, Business $business)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|string|in:admin,manager,staff',
            'permissions' => 'required|array',
            'permissions.*' => 'required|string',
            'status' => 'required|string|in:active,inactive',
            'joined_at' => 'required|date',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'salary' => 'nullable|numeric|min:0',
            'bank_details' => 'nullable|array',
            'bank_details.account_name' => 'required_with:bank_details|string|max:255',
            'bank_details.account_number' => 'required_with:bank_details|string|max:50',
            'bank_details.bank_name' => 'required_with:bank_details|string|max:255',
            'bank_details.bank_code' => 'required_with:bank_details|string|max:50',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.name' => 'required_with:emergency_contact|string|max:255',
            'emergency_contact.phone' => 'required_with:emergency_contact|string|max:20',
            'emergency_contact.relationship' => 'required_with:emergency_contact|string|max:100',
            'documents' => 'nullable|array',
            'documents.*.type' => 'required|string|max:50',
            'documents.*.file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);

        $staff = $business->staff()->create([
            'user_id' => $request->user_id,
            'role' => $request->role,
            'permissions' => $request->permissions,
            'status' => $request->status,
            'joined_at' => $request->joined_at,
            'commission_rate' => $request->commission_rate,
            'salary' => $request->salary,
            'bank_details' => $request->bank_details,
            'emergency_contact' => $request->emergency_contact
        ]);

        // Handle document uploads
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $path = $document['file']->store('staff/documents', 'public');
                $staff->documents()->create([
                    'type' => $document['type'],
                    'path' => $path
                ]);
            }
        }

        return new BusinessStaffResource($staff);
    }

    /**
     * Get staff member details
     */
    public function show(Business $business, BusinessStaff $staff)
    {
        $staff->load(['user', 'permissions', 'documents']);

        return new BusinessStaffResource($staff);
    }

    /**
     * Update staff member
     */
    public function update(Request $request, Business $business, BusinessStaff $staff)
    {
        $request->validate([
            'role' => 'sometimes|required|string|in:admin,manager,staff',
            'permissions' => 'sometimes|required|array',
            'permissions.*' => 'required|string',
            'status' => 'sometimes|required|string|in:active,inactive',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'salary' => 'nullable|numeric|min:0',
            'bank_details' => 'nullable|array',
            'bank_details.account_name' => 'required_with:bank_details|string|max:255',
            'bank_details.account_number' => 'required_with:bank_details|string|max:50',
            'bank_details.bank_name' => 'required_with:bank_details|string|max:255',
            'bank_details.bank_code' => 'required_with:bank_details|string|max:50',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.name' => 'required_with:emergency_contact|string|max:255',
            'emergency_contact.phone' => 'required_with:emergency_contact|string|max:20',
            'emergency_contact.relationship' => 'required_with:emergency_contact|string|max:100',
            'documents' => 'nullable|array',
            'documents.*.type' => 'required|string|max:50',
            'documents.*.file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);

        $staff->update([
            'role' => $request->role ?? $staff->role,
            'permissions' => $request->permissions ?? $staff->permissions,
            'status' => $request->status ?? $staff->status,
            'commission_rate' => $request->commission_rate ?? $staff->commission_rate,
            'salary' => $request->salary ?? $staff->salary,
            'bank_details' => $request->bank_details ?? $staff->bank_details,
            'emergency_contact' => $request->emergency_contact ?? $staff->emergency_contact
        ]);

        // Handle document uploads
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $path = $document['file']->store('staff/documents', 'public');
                $staff->documents()->create([
                    'type' => $document['type'],
                    'path' => $path
                ]);
            }
        }

        return new BusinessStaffResource($staff);
    }

    /**
     * Delete staff member
     */
    public function destroy(Business $business, BusinessStaff $staff)
    {
        // Delete documents
        foreach ($staff->documents as $document) {
            Storage::disk('public')->delete($document->path);
            $document->delete();
        }

        $staff->delete();

        return response()->json(['message' => 'Staff member deleted successfully']);
    }

    /**
     * Activate staff member
     */
    public function activate(Business $business, BusinessStaff $staff)
    {
        $staff->update(['status' => 'active']);

        return new BusinessStaffResource($staff);
    }

    /**
     * Deactivate staff member
     */
    public function deactivate(Business $business, BusinessStaff $staff)
    {
        $staff->update(['status' => 'inactive']);

        return new BusinessStaffResource($staff);
    }

    /**
     * Update staff permissions
     */
    public function updatePermissions(Request $request, Business $business, BusinessStaff $staff)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'required|string'
        ]);

        $staff->update(['permissions' => $request->permissions]);

        return new BusinessStaffResource($staff);
    }

    /**
     * Get staff performance metrics
     */
    public function performance(Business $business, BusinessStaff $staff)
    {
        $metrics = [
            'total_orders_handled' => $staff->orders()->count(),
            'average_order_value' => $staff->orders()->avg('total'),
            'customer_satisfaction_score' => $staff->reviews()->avg('rating'),
            'attendance_rate' => $staff->attendance()->where('status', 'present')->count() / 
                max($staff->attendance()->count(), 1) * 100,
            'recent_activity' => [
                'orders' => $staff->orders()
                    ->with(['customer', 'items'])
                    ->latest()
                    ->take(5)
                    ->get(),
                'reviews' => $staff->reviews()
                    ->with(['customer'])
                    ->latest()
                    ->take(5)
                    ->get()
            ]
        ];

        return response()->json($metrics);
    }

    /**
     * Get staff schedule
     */
    public function schedule(Request $request, Business $business, BusinessStaff $staff)
    {
        $query = $staff->schedules();

        // Apply filters
        if ($request->has('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        $schedule = $query->orderBy('date')
            ->get();

        return response()->json($schedule);
    }

    /**
     * Update working hours
     */
    public function updateWorkingHours(Request $request, BusinessStaff $staff)
    {
        try {
            $validator = Validator::make($request->all(), [
                'working_hours' => 'required|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $staff = $this->staffService->updateWorkingHours($staff, $request->working_hours);

            return response()->json([
                'status' => 'success',
                'message' => 'Staff working hours updated successfully',
                'data' => $staff
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update staff working hours'
            ], 500);
        }
    }

    /**
     * Update staff commission
     */
    public function updateCommission(Request $request, BusinessStaff $staff)
    {
        try {
            $validator = Validator::make($request->all(), [
                'commission_rate' => 'required|numeric|min:0|max:100'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $staff = $this->staffService->updateCommission($staff, $request->commission_rate);

            return response()->json([
                'status' => 'success',
                'message' => 'Staff commission rate updated successfully',
                'data' => $staff
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update staff commission rate'
            ], 500);
        }
    }

    /**
     * Update staff last active status
     */
    public function updateLastActive(BusinessStaff $staff)
    {
        try {
            $staff = $this->staffService->updateLastActive($staff);

            return response()->json([
                'status' => 'success',
                'data' => $staff
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update staff last active status'
            ], 500);
        }
    }

    /**
     * Get available roles
     */
    public function getRoles()
    {
        return response()->json(['roles' => BusinessStaff::ROLES]);
    }

    /**
     * Get available permissions
     */
    public function getPermissions()
    {
        return response()->json(['permissions' => BusinessStaff::PERMISSIONS]);
    }
} 