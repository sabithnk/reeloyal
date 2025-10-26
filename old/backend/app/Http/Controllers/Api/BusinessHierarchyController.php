<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BusinessHierarchyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BusinessHierarchyController extends Controller
{
    protected $businessHierarchyService;

    public function __construct(BusinessHierarchyService $businessHierarchyService)
    {
        $this->businessHierarchyService = $businessHierarchyService;
    }

    /**
     * Create a new business hierarchy relationship
     */
    public function create(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'parent_business_id' => 'required|exists:businesses,id',
                'child_business_id' => 'required|exists:businesses,id',
                'relationship_type' => 'required|string',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $hierarchy = $this->businessHierarchyService->createHierarchy($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Business hierarchy created successfully',
                'data' => $hierarchy
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating business hierarchy',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update an existing business hierarchy relationship
     */
    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'parent_business_id' => 'sometimes|exists:businesses,id',
                'child_business_id' => 'sometimes|exists:businesses,id',
                'relationship_type' => 'sometimes|string',
                'is_active' => 'sometimes|boolean',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $hierarchy = $this->businessHierarchyService->updateHierarchy($id, $request->all());

            return response()->json([
                'success' => true,
                'message' => 'Business hierarchy updated successfully',
                'data' => $hierarchy
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating business hierarchy',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the complete hierarchy tree for a business
     */
    public function getHierarchyTree($businessId)
    {
        try {
            $tree = $this->businessHierarchyService->getHierarchyTree($businessId);

            return response()->json([
                'success' => true,
                'data' => $tree
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving business hierarchy tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all ancestors of a business
     */
    public function getAncestors($businessId)
    {
        try {
            $ancestors = $this->businessHierarchyService->getAncestors($businessId);

            return response()->json([
                'success' => true,
                'data' => $ancestors
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving business ancestors',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all siblings of a business
     */
    public function getSiblings($businessId)
    {
        try {
            $siblings = $this->businessHierarchyService->getSiblings($businessId);

            return response()->json([
                'success' => true,
                'data' => $siblings
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving business siblings',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all descendants of a business
     */
    public function getDescendants($businessId)
    {
        try {
            $descendants = $this->businessHierarchyService->getDescendants($businessId);

            return response()->json([
                'success' => true,
                'data' => $descendants
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving business descendants',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 