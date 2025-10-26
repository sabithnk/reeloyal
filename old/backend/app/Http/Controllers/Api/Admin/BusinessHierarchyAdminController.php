<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessHierarchy;
use App\Services\BusinessHierarchyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusinessHierarchyAdminController extends Controller
{
    protected $hierarchyService;

    public function __construct(BusinessHierarchyService $hierarchyService)
    {
        $this->hierarchyService = $hierarchyService;
    }

    public function index()
    {
        $hierarchies = BusinessHierarchy::with(['parentBusiness', 'childBusiness'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'data' => $hierarchies
        ]);
    }

    public function create(Request $request)
    {
        $request->validate([
            'parent_business_id' => 'required|exists:businesses,id',
            'child_business_id' => 'required|exists:businesses,id',
            'relationship_type' => ['required', Rule::in(['brand_distributor', 'brand_retailer', 'distributor_retailer'])],
            'data_sharing_rules' => 'nullable|array'
        ]);

        $parentBusiness = Business::findOrFail($request->parent_business_id);
        $childBusiness = Business::findOrFail($request->child_business_id);

        $hierarchy = $this->hierarchyService->createHierarchyLink(
            $parentBusiness,
            $childBusiness,
            $request->relationship_type,
            $request->data_sharing_rules
        );

        // Auto-approve if created by admin
        $this->hierarchyService->approveHierarchyLink($hierarchy);

        return response()->json([
            'message' => 'Business hierarchy link created and approved successfully',
            'data' => $hierarchy
        ]);
    }

    public function update(Request $request, BusinessHierarchy $hierarchy)
    {
        $request->validate([
            'relationship_type' => ['sometimes', Rule::in(['brand_distributor', 'brand_retailer', 'distributor_retailer'])],
            'data_sharing_rules' => 'sometimes|array',
            'status' => ['sometimes', Rule::in(['active', 'terminated'])]
        ]);

        if ($request->has('relationship_type')) {
            $parentBusiness = $hierarchy->parentBusiness;
            $childBusiness = $hierarchy->childBusiness;
            
            if (!$this->hierarchyService->validateBusinessTypes($parentBusiness, $childBusiness, $request->relationship_type)) {
                return response()->json([
                    'message' => 'Invalid business types for this relationship'
                ], 400);
            }

            $hierarchy->update(['relationship_type' => $request->relationship_type]);
        }

        if ($request->has('data_sharing_rules')) {
            $this->hierarchyService->updateDataSharingRules($hierarchy, $request->data_sharing_rules);
        }

        if ($request->has('status')) {
            if ($request->status === 'terminated') {
                $this->hierarchyService->terminateHierarchyLink($hierarchy);
            } else {
                $this->hierarchyService->approveHierarchyLink($hierarchy);
            }
        }

        return response()->json([
            'message' => 'Business hierarchy updated successfully',
            'data' => $hierarchy->fresh()
        ]);
    }

    public function destroy(BusinessHierarchy $hierarchy)
    {
        $this->hierarchyService->terminateHierarchyLink($hierarchy);

        return response()->json([
            'message' => 'Business hierarchy link terminated successfully'
        ]);
    }

    public function getHierarchyTree()
    {
        $hierarchies = BusinessHierarchy::with(['parentBusiness', 'childBusiness'])
            ->where('status', 'active')
            ->get();

        $tree = [];
        foreach ($hierarchies as $hierarchy) {
            if (!isset($tree[$hierarchy->parent_business_id])) {
                $tree[$hierarchy->parent_business_id] = [
                    'business' => $hierarchy->parentBusiness,
                    'children' => []
                ];
            }
            $tree[$hierarchy->parent_business_id]['children'][] = [
                'business' => $hierarchy->childBusiness,
                'relationship_type' => $hierarchy->relationship_type
            ];
        }

        return response()->json([
            'data' => $tree
        ]);
    }
} 