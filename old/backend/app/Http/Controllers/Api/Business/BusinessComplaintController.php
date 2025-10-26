<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessComplaint;
use App\Services\BusinessComplaintService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class BusinessComplaintController extends Controller
{
    protected $complaintService;

    public function __construct(BusinessComplaintService $complaintService)
    {
        $this->complaintService = $complaintService;
        $this->middleware('auth:api');
    }

    /**
     * Get list of complaints for a business
     */
    public function index(Request $request, Business $business)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'sometimes|string|in:product,service,behavior,safety,other',
                'status' => 'sometimes|string|in:pending,in_progress,resolved,closed,rejected',
                'priority' => 'sometimes|string|in:low,medium,high,urgent',
                'start_date' => 'sometimes|date',
                'end_date' => 'sometimes|date|after_or_equal:start_date',
                'per_page' => 'sometimes|integer|min:1|max:100'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $complaints = $this->complaintService->getComplaints($business, $request->all());

            return response()->json([
                'status' => 'success',
                'data' => $complaints
            ]);
        } catch (\Exception $e) {
            Log::error('Error retrieving complaints: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve complaints'
            ], 500);
        }
    }

    /**
     * Create a new complaint
     */
    public function store(Request $request, Business $business)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|string|in:product,service,behavior,safety,other',
                'title' => 'required|string|max:255',
                'description' => 'required|string|max:1000',
                'priority' => 'required|string|in:low,medium,high,urgent',
                'attachments' => 'sometimes|array',
                'attachments.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $complaint = $this->complaintService->createComplaint($business, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Complaint created successfully',
                'data' => $complaint
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating complaint: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create complaint'
            ], 500);
        }
    }

    /**
     * Get complaint details
     */
    public function show(Business $business, BusinessComplaint $complaint)
    {
        try {
            $complaint->load(['user', 'assignee', 'responses']);

            return response()->json([
                'status' => 'success',
                'data' => $complaint
            ]);
        } catch (\Exception $e) {
            Log::error('Error retrieving complaint: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve complaint'
            ], 500);
        }
    }

    /**
     * Update complaint status
     */
    public function updateStatus(Request $request, Business $business, BusinessComplaint $complaint)
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|string|in:pending,in_progress,resolved,closed,rejected',
                'resolution_notes' => 'required_if:status,resolved,closed,rejected|string|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $complaint = $this->complaintService->updateStatus($complaint, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Complaint status updated successfully',
                'data' => $complaint
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating complaint status: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update complaint status'
            ], 500);
        }
    }

    /**
     * Add response to complaint
     */
    public function addResponse(Request $request, Business $business, BusinessComplaint $complaint)
    {
        try {
            $validator = Validator::make($request->all(), [
                'response' => 'required|string|max:1000',
                'attachments' => 'sometimes|array',
                'attachments.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $response = $this->complaintService->addResponse($complaint, $request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Response added successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            Log::error('Error adding response: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add response'
            ], 500);
        }
    }

    /**
     * Assign complaint to staff member
     */
    public function assign(Request $request, Business $business, BusinessComplaint $complaint)
    {
        try {
            $validator = Validator::make($request->all(), [
                'assigned_to' => 'required|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $complaint = $this->complaintService->assignComplaint($complaint, $request->assigned_to);

            return response()->json([
                'status' => 'success',
                'message' => 'Complaint assigned successfully',
                'data' => $complaint
            ]);
        } catch (\Exception $e) {
            Log::error('Error assigning complaint: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to assign complaint'
            ], 500);
        }
    }

    /**
     * Get complaint statistics
     */
    public function statistics(Business $business)
    {
        try {
            $stats = $this->complaintService->getStatistics($business);

            return response()->json([
                'status' => 'success',
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Error retrieving complaint statistics: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve complaint statistics'
            ], 500);
        }
    }
} 