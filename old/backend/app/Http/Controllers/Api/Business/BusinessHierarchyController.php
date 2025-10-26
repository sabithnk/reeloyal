<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Api\Business\BaseController;
use App\Models\Business;
use App\Models\BusinessHierarchy;
use App\Services\BusinessHierarchyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class BusinessHierarchyController extends BaseController
{
    protected $hierarchyService;

    public function __construct(BusinessHierarchyService $hierarchyService)
    {
        $this->hierarchyService = $hierarchyService;
    }

    /**
     * Get the complete business hierarchy for the authenticated business
     */
    public function getHierarchy()
    {
        try {
            $business = auth()->user()->business;
            $hierarchy = $this->hierarchyService->getCompleteHierarchy($business->id);

            return $this->sendResponse($hierarchy, 'Business hierarchy retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving business hierarchy: ' . $e->getMessage());
            return $this->sendError('Error retrieving business hierarchy', [], 500);
        }
    }

    /**
     * Add a new business to the hierarchy
     */
    public function addBusiness(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'type' => 'required|in:branch,subsidiary,franchise',
                'parent_id' => 'required|exists:businesses,id',
                'address' => 'required|string',
                'contact_number' => 'required|string',
                'email' => 'required|email',
                'business_hours' => 'required|array',
                'business_hours.*.day' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
                'business_hours.*.open' => 'required|date_format:H:i',
                'business_hours.*.close' => 'required|date_format:H:i',
                'data_sharing_rules' => 'required|array',
                'data_sharing_rules.*' => 'required|in:inventory,sales,customers,staff',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            $result = $this->hierarchyService->addBusiness(
                $request->parent_id,
                $request->all()
            );

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            DB::commit();

            return $this->sendResponse($result['data'], 'Business added successfully to hierarchy');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error adding business to hierarchy: ' . $e->getMessage());
            return $this->sendError('Error adding business to hierarchy', [], 500);
        }
    }

    /**
     * Update business hierarchy relationship
     */
    public function updateHierarchy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
                'parent_id' => 'required|exists:businesses,id',
                'type' => 'required|in:branch,subsidiary,franchise',
                'data_sharing_rules' => 'required|array',
                'data_sharing_rules.*' => 'required|in:inventory,sales,customers,staff',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            $result = $this->hierarchyService->updateHierarchy(
                $request->business_id,
                $request->parent_id,
                $request->type,
                $request->data_sharing_rules
            );

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            DB::commit();

            return $this->sendResponse($result['data'], 'Business hierarchy updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating business hierarchy: ' . $e->getMessage());
            return $this->sendError('Error updating business hierarchy', [], 500);
        }
    }

    /**
     * Remove business from hierarchy
     */
    public function removeFromHierarchy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            $result = $this->hierarchyService->removeFromHierarchy($request->business_id);

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            DB::commit();

            return $this->sendResponse(null, 'Business removed from hierarchy successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error removing business from hierarchy: ' . $e->getMessage());
            return $this->sendError('Error removing business from hierarchy', [], 500);
        }
    }

    /**
     * Get shared data between businesses
     */
    public function getSharedData(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
                'data_type' => 'required|in:inventory,sales,customers,staff',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $data = $this->hierarchyService->getSharedData(
                $request->business_id,
                $request->data_type
            );

            return $this->sendResponse($data, 'Shared data retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving shared data: ' . $e->getMessage());
            return $this->sendError('Error retrieving shared data', [], 500);
        }
    }

    /**
     * Update data sharing rules
     */
    public function updateDataSharingRules(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
                'data_sharing_rules' => 'required|array',
                'data_sharing_rules.*' => 'required|in:inventory,sales,customers,staff',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            $result = $this->hierarchyService->updateDataSharingRules(
                $request->business_id,
                $request->data_sharing_rules
            );

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            DB::commit();

            return $this->sendResponse($result['data'], 'Data sharing rules updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating data sharing rules: ' . $e->getMessage());
            return $this->sendError('Error updating data sharing rules', [], 500);
        }
    }

    /**
     * Get business performance metrics across hierarchy
     */
    public function getHierarchyPerformance()
    {
        try {
            $business = auth()->user()->business;
            $metrics = $this->hierarchyService->getHierarchyPerformance($business->id);

            return $this->sendResponse($metrics, 'Hierarchy performance metrics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving hierarchy performance: ' . $e->getMessage());
            return $this->sendError('Error retrieving hierarchy performance', [], 500);
        }
    }

    public function requestLink(Request $request)
    {
        $request->validate([
            'parent_business_id' => 'required|exists:businesses,id',
            'relationship_type' => ['required', Rule::in(['brand_distributor', 'brand_retailer', 'distributor_retailer'])],
            'data_sharing_rules' => 'nullable|array'
        ]);

        $childBusiness = $request->user()->business;

        // Check if relationship already exists
        $existingLink = BusinessHierarchy::where('parent_business_id', $request->parent_business_id)
            ->where('child_business_id', $childBusiness->id)
            ->first();

        if ($existingLink) {
            return response()->json([
                'message' => 'A relationship request already exists'
            ], 400);
        }

        // Validate business types based on relationship
        $parentBusiness = Business::findOrFail($request->parent_business_id);
        
        if (!$this->validateBusinessTypes($parentBusiness, $childBusiness, $request->relationship_type)) {
            return response()->json([
                'message' => 'Invalid business types for this relationship'
            ], 400);
        }

        $hierarchy = BusinessHierarchy::create([
            'parent_business_id' => $request->parent_business_id,
            'child_business_id' => $childBusiness->id,
            'relationship_type' => $request->relationship_type,
            'data_sharing_rules' => $request->data_sharing_rules,
            'status' => 'pending'
        ]);

        return response()->json([
            'message' => 'Relationship request sent successfully',
            'data' => $hierarchy
        ]);
    }

    public function approveLink(Request $request, BusinessHierarchy $hierarchy)
    {
        // Check if user owns the parent business
        if ($request->user()->business->id !== $hierarchy->parent_business_id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $hierarchy->approve();

        return response()->json([
            'message' => 'Relationship approved successfully',
            'data' => $hierarchy
        ]);
    }

    public function rejectLink(Request $request, BusinessHierarchy $hierarchy)
    {
        // Check if user owns the parent business
        if ($request->user()->business->id !== $hierarchy->parent_business_id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $hierarchy->update(['status' => 'rejected']);

        return response()->json([
            'message' => 'Relationship rejected successfully'
        ]);
    }

    public function terminateLink(Request $request, BusinessHierarchy $hierarchy)
    {
        // Check if user owns either the parent or child business
        if (!in_array($request->user()->business->id, [$hierarchy->parent_business_id, $hierarchy->child_business_id])) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $hierarchy->terminate();

        return response()->json([
            'message' => 'Relationship terminated successfully'
        ]);
    }

    public function getLinkedBusinesses(Request $request)
    {
        $business = $request->user()->business;
        $type = $request->query('type', 'all'); // all, parent, child

        $query = BusinessHierarchy::query();

        if ($type === 'parent' || $type === 'all') {
            $query->orWhere('child_business_id', $business->id);
        }

        if ($type === 'child' || $type === 'all') {
            $query->orWhere('parent_business_id', $business->id);
        }

        $hierarchies = $query->with(['parentBusiness', 'childBusiness'])
            ->where('status', 'active')
            ->get();

        return response()->json([
            'data' => $hierarchies
        ]);
    }

    public function updateDataSharingRules(Request $request, BusinessHierarchy $hierarchy)
    {
        // Check if user owns the parent business
        if ($request->user()->business->id !== $hierarchy->parent_business_id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $request->validate([
            'data_sharing_rules' => 'required|array'
        ]);

        $hierarchy->update([
            'data_sharing_rules' => $request->data_sharing_rules
        ]);

        return response()->json([
            'message' => 'Data sharing rules updated successfully',
            'data' => $hierarchy
        ]);
    }

    private function validateBusinessTypes(Business $parent, Business $child, string $relationshipType): bool
    {
        return match($relationshipType) {
            'brand_distributor' => $parent->type === 'brand_hq' && $child->type === 'distributor',
            'brand_retailer' => $parent->type === 'brand_hq' && $child->type === 'retailer',
            'distributor_retailer' => $parent->type === 'distributor' && $child->type === 'retailer',
            default => false
        };
    }
} 