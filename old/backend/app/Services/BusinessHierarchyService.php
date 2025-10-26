<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessHierarchy;
use App\Models\BusinessType;
use App\Models\BusinessHour;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BusinessHierarchyService extends BaseService
{
    public function __construct()
    {
        parent::__construct(BusinessHierarchy::class);
    }

    /**
     * Create a new business hierarchy relationship
     */
    public function createHierarchy(array $data): BusinessHierarchy
    {
        try {
            return DB::transaction(function () use ($data) {
                // Validate business types compatibility
                $this->validateBusinessTypes($data['parent_business_id'], $data['child_business_id']);

                // Create the hierarchy relationship
                $hierarchy = BusinessHierarchy::create($data);

                // Update business settings if needed
                $this->updateBusinessSettings($hierarchy);

                return $hierarchy;
            });
        } catch (\Exception $e) {
            Log::error('Error creating business hierarchy: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing business hierarchy relationship
     */
    public function updateHierarchy(int $id, array $data): BusinessHierarchy
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $hierarchy = BusinessHierarchy::findOrFail($id);

                // Validate business types compatibility if businesses are being changed
                if (isset($data['parent_business_id']) || isset($data['child_business_id'])) {
                    $this->validateBusinessTypes(
                        $data['parent_business_id'] ?? $hierarchy->parent_business_id,
                        $data['child_business_id'] ?? $hierarchy->child_business_id
                    );
                }

                $hierarchy->update($data);

                // Update business settings if needed
                $this->updateBusinessSettings($hierarchy);

                return $hierarchy;
            });
        } catch (\Exception $e) {
            Log::error('Error updating business hierarchy: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get the complete hierarchy tree for a business
     */
    public function getHierarchyTree(int $businessId): Collection
    {
        $business = Business::findOrFail($businessId);
        $tree = collect();

        // Get ancestors
        $ancestors = $this->getAncestors($businessId);
        $tree->put('ancestors', $ancestors);

        // Get siblings
        $siblings = $this->getSiblings($businessId);
        $tree->put('siblings', $siblings);

        // Get descendants
        $descendants = $this->getDescendants($businessId);
        $tree->put('descendants', $descendants);

        return $tree;
    }

    /**
     * Get all ancestors of a business
     */
    public function getAncestors(int $businessId): Collection
    {
        $ancestors = collect();
        $current = Business::findOrFail($businessId);

        while ($current->hierarchyAsChild) {
            $ancestors->push($current->hierarchyAsChild->parentBusiness);
            $current = $current->hierarchyAsChild->parentBusiness;
        }

        return $ancestors;
    }

    /**
     * Get all siblings of a business
     */
    public function getSiblings(int $businessId): Collection
    {
        $business = Business::findOrFail($businessId);
        
        if (!$business->hierarchyAsChild) {
            return collect();
        }

        return BusinessHierarchy::where('parent_business_id', $business->hierarchyAsChild->parent_business_id)
            ->where('child_business_id', '!=', $businessId)
            ->with('childBusiness')
            ->get()
            ->pluck('childBusiness');
    }

    /**
     * Get all descendants of a business
     */
    public function getDescendants(int $businessId): Collection
    {
        $descendants = collect();
        $children = BusinessHierarchy::where('parent_business_id', $businessId)
            ->with('childBusiness')
            ->get();

        foreach ($children as $child) {
            $descendants->push($child->childBusiness);
            $descendants = $descendants->merge($this->getDescendants($child->child_business_id));
        }

        return $descendants;
    }

    /**
     * Validate business types compatibility
     */
    protected function validateBusinessTypes(int $parentId, int $childId): void
    {
        $parent = Business::findOrFail($parentId);
        $child = Business::findOrFail($childId);

        $parentType = $parent->businessType;
        $childType = $child->businessType;

        // Check if the relationship is allowed based on business types
        if (!$this->isValidRelationship($parentType, $childType)) {
            throw new \Exception('Invalid business relationship: ' . $parentType->name . ' cannot be parent of ' . $childType->name);
        }
    }

    /**
     * Check if a business relationship is valid
     */
    protected function isValidRelationship(BusinessType $parentType, BusinessType $childType): bool
    {
        // Implement your business rules here
        // For example:
        // - Brand HQ can only have Distributors as children
        // - Distributors can only have Retailers as children
        // - Retailers cannot have children

        $validRelationships = [
            'brand_hq' => ['distributor'],
            'distributor' => ['retailer'],
            'retailer' => []
        ];

        return in_array($childType->code, $validRelationships[$parentType->code] ?? []);
    }

    /**
     * Update business settings based on hierarchy changes
     */
    protected function updateBusinessSettings(BusinessHierarchy $hierarchy): void
    {
        $parent = $hierarchy->parentBusiness;
        $child = $hierarchy->childBusiness;

        // Update child business settings based on parent
        $child->update([
            'settings' => array_merge(
                $child->settings ?? [],
                [
                    'parent_business_id' => $parent->id,
                    'hierarchy_level' => $parent->settings['hierarchy_level'] + 1,
                    'inherited_settings' => $parent->settings['inheritable_settings'] ?? []
                ]
            )
        ]);
    }

    /**
     * Get complete business hierarchy
     */
    public function getCompleteHierarchy(int $businessId): array
    {
        $business = Business::findOrFail($businessId);
        
        // Get all businesses in the hierarchy
        $hierarchy = BusinessHierarchy::where('parent_id', $businessId)
            ->orWhere('business_id', $businessId)
            ->with(['business', 'parent'])
            ->get();

        // Build the hierarchy tree
        $tree = $this->buildHierarchyTree($hierarchy, $businessId);

        return [
            'business' => $business,
            'hierarchy' => $tree,
        ];
    }

    /**
     * Add a new business to the hierarchy
     */
    public function addBusiness(int $parentId, array $data): array
    {
        try {
            // Validate parent business
            $parentBusiness = Business::findOrFail($parentId);

            // Create new business
            $business = Business::create([
                'name' => $data['name'],
                'address' => $data['address'],
                'contact_number' => $data['contact_number'],
                'email' => $data['email'],
                'status' => 'active',
            ]);

            // Create business hours
            foreach ($data['business_hours'] as $hours) {
                BusinessHour::create([
                    'business_id' => $business->id,
                    'day' => $hours['day'],
                    'open_time' => $hours['open'],
                    'close_time' => $hours['close'],
                ]);
            }

            // Create hierarchy relationship
            BusinessHierarchy::create([
                'business_id' => $business->id,
                'parent_id' => $parentId,
                'type' => $data['type'],
                'data_sharing_rules' => $data['data_sharing_rules'],
            ]);

            return [
                'success' => true,
                'message' => 'Business added successfully',
                'data' => $business->load('hours', 'hierarchy'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error adding business: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update business hierarchy relationship
     */
    public function updateHierarchyRelationship(
        int $businessId,
        int $parentId,
        string $type,
        array $dataSharingRules
    ): array {
        try {
            // Validate businesses
            $business = Business::findOrFail($businessId);
            $parentBusiness = Business::findOrFail($parentId);

            // Check for circular reference
            if ($this->wouldCreateCircularReference($businessId, $parentId)) {
                return [
                    'success' => false,
                    'message' => 'This change would create a circular reference in the hierarchy',
                ];
            }

            // Update hierarchy
            $hierarchy = BusinessHierarchy::where('business_id', $businessId)->first();
            $hierarchy->update([
                'parent_id' => $parentId,
                'type' => $type,
                'data_sharing_rules' => $dataSharingRules,
            ]);

            return [
                'success' => true,
                'message' => 'Hierarchy updated successfully',
                'data' => $hierarchy->load('business', 'parent'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error updating hierarchy: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Remove business from hierarchy
     */
    public function removeFromHierarchy(int $businessId): array
    {
        try {
            $hierarchy = BusinessHierarchy::where('business_id', $businessId)->first();

            if (!$hierarchy) {
                return [
                    'success' => false,
                    'message' => 'Business not found in hierarchy',
                ];
            }

            // Check if business has children
            $hasChildren = BusinessHierarchy::where('parent_id', $businessId)->exists();
            if ($hasChildren) {
                return [
                    'success' => false,
                    'message' => 'Cannot remove business with existing children in hierarchy',
                ];
            }

            $hierarchy->delete();

            return [
                'success' => true,
                'message' => 'Business removed from hierarchy successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error removing business from hierarchy: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get shared data between businesses
     */
    public function getSharedData(int $businessId, string $dataType): Collection
    {
        $business = Business::findOrFail($businessId);
        $hierarchy = BusinessHierarchy::where('business_id', $businessId)->first();

        if (!$hierarchy || !in_array($dataType, $hierarchy->data_sharing_rules)) {
            return collect([]);
        }

        // Get all businesses that share data
        $relatedBusinesses = $this->getRelatedBusinesses($businessId, $dataType);

        // Fetch and return shared data based on type
        switch ($dataType) {
            case 'inventory':
                return $this->getSharedInventory($relatedBusinesses);
            case 'sales':
                return $this->getSharedSales($relatedBusinesses);
            case 'customers':
                return $this->getSharedCustomers($relatedBusinesses);
            case 'staff':
                return $this->getSharedStaff($relatedBusinesses);
            default:
                return collect([]);
        }
    }

    /**
     * Update data sharing rules
     */
    public function updateDataSharingRules(int $businessId, array $rules): array
    {
        try {
            $hierarchy = BusinessHierarchy::where('business_id', $businessId)->first();

            if (!$hierarchy) {
                return [
                    'success' => false,
                    'message' => 'Business not found in hierarchy',
                ];
            }

            $hierarchy->update([
                'data_sharing_rules' => $rules,
            ]);

            return [
                'success' => true,
                'message' => 'Data sharing rules updated successfully',
                'data' => $hierarchy,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error updating data sharing rules: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get business performance metrics across hierarchy
     */
    public function getHierarchyPerformance(int $businessId): array
    {
        $business = Business::findOrFail($businessId);
        $hierarchy = $this->getCompleteHierarchy($businessId);

        $metrics = [
            'total_sales' => 0,
            'total_orders' => 0,
            'total_customers' => 0,
            'average_order_value' => 0,
            'businesses' => [],
        ];

        // Calculate metrics for each business in hierarchy
        foreach ($hierarchy['hierarchy'] as $node) {
            $businessMetrics = $this->calculateBusinessMetrics($node['business']->id);
            $metrics['total_sales'] += $businessMetrics['total_sales'];
            $metrics['total_orders'] += $businessMetrics['total_orders'];
            $metrics['total_customers'] += $businessMetrics['total_customers'];
            
            $metrics['businesses'][] = [
                'id' => $node['business']->id,
                'name' => $node['business']->name,
                'metrics' => $businessMetrics,
            ];
        }

        // Calculate average order value
        if ($metrics['total_orders'] > 0) {
            $metrics['average_order_value'] = $metrics['total_sales'] / $metrics['total_orders'];
        }

        return $metrics;
    }

    /**
     * Build hierarchy tree from flat structure
     */
    private function buildHierarchyTree(Collection $hierarchy, int $rootId): array
    {
        $tree = [];
        $children = $hierarchy->where('parent_id', $rootId);

        foreach ($children as $child) {
            $node = [
                'business' => $child->business,
                'type' => $child->type,
                'data_sharing_rules' => $child->data_sharing_rules,
                'children' => $this->buildHierarchyTree($hierarchy, $child->business_id),
            ];
            $tree[] = $node;
        }

        return $tree;
    }

    /**
     * Check if a hierarchy change would create a circular reference
     */
    private function wouldCreateCircularReference(int $businessId, int $newParentId): bool
    {
        $currentParent = $newParentId;
        $visited = [$businessId];

        while ($currentParent) {
            if (in_array($currentParent, $visited)) {
                return true;
            }

            $visited[] = $currentParent;
            $hierarchy = BusinessHierarchy::where('business_id', $currentParent)->first();
            $currentParent = $hierarchy ? $hierarchy->parent_id : null;
        }

        return false;
    }

    /**
     * Get related businesses that share data
     */
    private function getRelatedBusinesses(int $businessId, string $dataType): Collection
    {
        $business = Business::findOrFail($businessId);
        $hierarchy = BusinessHierarchy::where('business_id', $businessId)->first();

        if (!$hierarchy) {
            return collect([]);
        }

        // Get all businesses in the hierarchy that share this data type
        return BusinessHierarchy::where(function ($query) use ($businessId, $hierarchy) {
            $query->where('business_id', $businessId)
                ->orWhere('parent_id', $hierarchy->parent_id);
        })
        ->whereHas('business', function ($query) use ($dataType) {
            $query->whereJsonContains('data_sharing_rules', $dataType);
        })
        ->with('business')
        ->get()
        ->pluck('business');
    }

    /**
     * Calculate business performance metrics
     */
    private function calculateBusinessMetrics(int $businessId): array
    {
        // TODO: Implement actual metrics calculation based on your data model
        return [
            'total_sales' => 0,
            'total_orders' => 0,
            'total_customers' => 0,
            'average_order_value' => 0,
        ];
    }

    /**
     * Get shared inventory data
     */
    private function getSharedInventory(Collection $businesses): Collection
    {
        // TODO: Implement inventory sharing logic
        return collect([]);
    }

    /**
     * Get shared sales data
     */
    private function getSharedSales(Collection $businesses): Collection
    {
        // TODO: Implement sales sharing logic
        return collect([]);
    }

    /**
     * Get shared customer data
     */
    private function getSharedCustomers(Collection $businesses): Collection
    {
        // TODO: Implement customer sharing logic
        return collect([]);
    }

    /**
     * Get shared staff data
     */
    private function getSharedStaff(Collection $businesses): Collection
    {
        // TODO: Implement staff sharing logic
        return collect([]);
    }

    public function createHierarchyLink(
        Business $parentBusiness,
        Business $childBusiness,
        string $relationshipType,
        ?array $dataSharingRules = null
    ): BusinessHierarchy {
        return DB::transaction(function () use ($parentBusiness, $childBusiness, $relationshipType, $dataSharingRules) {
            // Validate relationship types
            if (!$this->validateBusinessTypes($parentBusiness, $childBusiness, $relationshipType)) {
                throw new \InvalidArgumentException('Invalid business types for this relationship');
            }

            // Check for existing relationships
            $existingLink = BusinessHierarchy::where('parent_business_id', $parentBusiness->id)
                ->where('child_business_id', $childBusiness->id)
                ->first();

            if ($existingLink) {
                throw new \InvalidArgumentException('A relationship already exists between these businesses');
            }

            // Create the hierarchy link
            $hierarchy = BusinessHierarchy::create([
                'parent_business_id' => $parentBusiness->id,
                'child_business_id' => $childBusiness->id,
                'relationship_type' => $relationshipType,
                'data_sharing_rules' => $dataSharingRules,
                'status' => 'pending'
            ]);

            Log::info('Business hierarchy link created', [
                'parent_business_id' => $parentBusiness->id,
                'child_business_id' => $childBusiness->id,
                'relationship_type' => $relationshipType
            ]);

            return $hierarchy;
        });
    }

    public function approveHierarchyLink(BusinessHierarchy $hierarchy): void
    {
        DB::transaction(function () use ($hierarchy) {
            $hierarchy->approve();

            Log::info('Business hierarchy link approved', [
                'hierarchy_id' => $hierarchy->id,
                'parent_business_id' => $hierarchy->parent_business_id,
                'child_business_id' => $hierarchy->child_business_id
            ]);
        });
    }

    public function terminateHierarchyLink(BusinessHierarchy $hierarchy): void
    {
        DB::transaction(function () use ($hierarchy) {
            $hierarchy->terminate();

            Log::info('Business hierarchy link terminated', [
                'hierarchy_id' => $hierarchy->id,
                'parent_business_id' => $hierarchy->parent_business_id,
                'child_business_id' => $hierarchy->child_business_id
            ]);
        });
    }

    public function getLinkedBusinesses(Business $business, string $type = 'all'): array
    {
        $query = BusinessHierarchy::query();

        if ($type === 'parent' || $type === 'all') {
            $query->orWhere('child_business_id', $business->id);
        }

        if ($type === 'child' || $type === 'all') {
            $query->orWhere('parent_business_id', $business->id);
        }

        return $query->with(['parentBusiness', 'childBusiness'])
            ->where('status', 'active')
            ->get()
            ->toArray();
    }

    public function updateDataSharingRules(BusinessHierarchy $hierarchy, array $rules): void
    {
        DB::transaction(function () use ($hierarchy, $rules) {
            $hierarchy->update([
                'data_sharing_rules' => $rules
            ]);

            Log::info('Business hierarchy data sharing rules updated', [
                'hierarchy_id' => $hierarchy->id,
                'rules' => $rules
            ]);
        });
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