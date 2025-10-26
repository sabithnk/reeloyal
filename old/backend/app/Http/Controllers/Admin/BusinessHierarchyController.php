<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessHierarchy;
use App\Models\BusinessType;
use App\Notifications\HierarchyLinkRequestNotification;
use App\Notifications\HierarchyLinkApprovedNotification;
use App\Notifications\HierarchyLinkRejectedNotification;
use App\Notifications\HierarchySeverRequestNotification;
use App\Notifications\HierarchySeveredNotification;
use App\Notifications\HierarchySeverRejectedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessHierarchyController extends Controller
{
    public function index()
    {
        $hierarchies = BusinessHierarchy::with(['parent', 'child', 'approver'])
            ->latest()
            ->paginate(10);

        $stats = [
            'total' => BusinessHierarchy::count(),
            'active' => BusinessHierarchy::where('status', BusinessHierarchy::STATUS_APPROVED)->count(),
            'pending' => BusinessHierarchy::where('status', BusinessHierarchy::STATUS_PENDING)->count(),
            'suspended' => BusinessHierarchy::where('status', BusinessHierarchy::STATUS_SUSPENDED)->count(),
            'severed' => BusinessHierarchy::where('status', BusinessHierarchy::STATUS_SEVERED)->count(),
        ];

        $typeDistribution = BusinessHierarchy::select('relationship_type', DB::raw('count(*) as count'))
            ->groupBy('relationship_type')
            ->get();

        $recentActivity = BusinessHierarchy::with(['parent', 'child', 'approver'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.business.hierarchy.index', compact(
            'hierarchies',
            'stats',
            'typeDistribution',
            'recentActivity'
        ));
    }

    public function create()
    {
        $businesses = Business::where('status', 'active')->get();
        $relationshipTypes = [
            BusinessHierarchy::TYPE_BRAND_DISTRIBUTOR => 'Brand to Distributor',
            BusinessHierarchy::TYPE_BRAND_RETAILER => 'Brand to Retailer',
            BusinessHierarchy::TYPE_DISTRIBUTOR_RETAILER => 'Distributor to Retailer',
            BusinessHierarchy::TYPE_BRAND_BRANCH => 'Brand to Branch',
            BusinessHierarchy::TYPE_DISTRIBUTOR_BRANCH => 'Distributor to Branch',
        ];

        $dataSharingRules = [
            BusinessHierarchy::DATA_SALES => 'Sales Data',
            BusinessHierarchy::DATA_CUSTOMERS => 'Customer Data',
            BusinessHierarchy::DATA_LOYALTY => 'Loyalty Data',
            BusinessHierarchy::DATA_INVENTORY => 'Inventory Data',
            BusinessHierarchy::DATA_ANALYTICS => 'Analytics Data',
            BusinessHierarchy::DATA_REFERRALS => 'Referral Data',
        ];

        return view('admin.business.hierarchy.create', compact(
            'businesses',
            'relationshipTypes',
            'dataSharingRules'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'required|exists:businesses,id',
            'child_id' => 'required|exists:businesses,id|different:parent_id',
            'relationship_type' => [
                'required',
                Rule::in([
                    BusinessHierarchy::TYPE_BRAND_DISTRIBUTOR,
                    BusinessHierarchy::TYPE_BRAND_RETAILER,
                    BusinessHierarchy::TYPE_DISTRIBUTOR_RETAILER,
                    BusinessHierarchy::TYPE_BRAND_BRANCH,
                    BusinessHierarchy::TYPE_DISTRIBUTOR_BRANCH,
                ]),
            ],
            'data_sharing_rules' => 'nullable|array',
            'data_sharing_rules.*' => [
                Rule::in([
                    BusinessHierarchy::DATA_SALES,
                    BusinessHierarchy::DATA_CUSTOMERS,
                    BusinessHierarchy::DATA_LOYALTY,
                    BusinessHierarchy::DATA_INVENTORY,
                    BusinessHierarchy::DATA_ANALYTICS,
                    BusinessHierarchy::DATA_REFERRALS,
                ]),
            ],
            'is_exclusive_relationship' => 'boolean',
            'settings' => 'nullable|array',
        ]);

        // Check for existing relationship
        $exists = BusinessHierarchy::where('parent_id', $validated['parent_id'])
            ->where('child_id', $validated['child_id'])
            ->where('relationship_type', $validated['relationship_type'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['relationship' => 'This relationship already exists.']);
        }

        // Create the hierarchy relationship
        $hierarchy = BusinessHierarchy::create($validated);

        // Log the creation
        $this->logHierarchyAction($hierarchy, 'created', null, $validated);

        // Notify the parent business
        $hierarchy->parent->notify(new HierarchyLinkRequestNotification($hierarchy));

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship created successfully.');
    }

    public function show(BusinessHierarchy $hierarchy)
    {
        $hierarchy->load(['parent', 'child', 'approver']);
        
        $auditLogs = $hierarchy->auditLogs()
            ->with('user')
            ->latest()
            ->paginate(10);

        return view('admin.business.hierarchy.show', compact('hierarchy', 'auditLogs'));
    }

    public function edit(BusinessHierarchy $hierarchy)
    {
        $businesses = Business::where('status', 'active')->get();
        $relationshipTypes = [
            BusinessHierarchy::TYPE_BRAND_DISTRIBUTOR => 'Brand to Distributor',
            BusinessHierarchy::TYPE_BRAND_RETAILER => 'Brand to Retailer',
            BusinessHierarchy::TYPE_DISTRIBUTOR_RETAILER => 'Distributor to Retailer',
            BusinessHierarchy::TYPE_BRAND_BRANCH => 'Brand to Branch',
            BusinessHierarchy::TYPE_DISTRIBUTOR_BRANCH => 'Distributor to Branch',
        ];

        $dataSharingRules = [
            BusinessHierarchy::DATA_SALES => 'Sales Data',
            BusinessHierarchy::DATA_CUSTOMERS => 'Customer Data',
            BusinessHierarchy::DATA_LOYALTY => 'Loyalty Data',
            BusinessHierarchy::DATA_INVENTORY => 'Inventory Data',
            BusinessHierarchy::DATA_ANALYTICS => 'Analytics Data',
            BusinessHierarchy::DATA_REFERRALS => 'Referral Data',
        ];

        return view('admin.business.hierarchy.edit', compact(
            'hierarchy',
            'businesses',
            'relationshipTypes',
            'dataSharingRules'
        ));
    }

    public function update(Request $request, BusinessHierarchy $hierarchy)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    BusinessHierarchy::STATUS_PENDING,
                    BusinessHierarchy::STATUS_APPROVED,
                    BusinessHierarchy::STATUS_REJECTED,
                    BusinessHierarchy::STATUS_SUSPENDED,
                    BusinessHierarchy::STATUS_SEVERED,
                ]),
            ],
            'data_sharing_rules' => 'nullable|array',
            'data_sharing_rules.*' => [
                Rule::in([
                    BusinessHierarchy::DATA_SALES,
                    BusinessHierarchy::DATA_CUSTOMERS,
                    BusinessHierarchy::DATA_LOYALTY,
                    BusinessHierarchy::DATA_INVENTORY,
                    BusinessHierarchy::DATA_ANALYTICS,
                    BusinessHierarchy::DATA_REFERRALS,
                ]),
            ],
            'is_exclusive_relationship' => 'boolean',
            'settings' => 'nullable|array',
            'justification' => 'required_if:status,' . BusinessHierarchy::STATUS_SEVERED,
        ]);

        $oldValues = $hierarchy->toArray();

        if ($validated['status'] === BusinessHierarchy::STATUS_APPROVED) {
            $validated['approved_at'] = now();
            $validated['approved_by'] = auth()->id();
        }

        $hierarchy->update($validated);

        // Log the update
        $this->logHierarchyAction(
            $hierarchy,
            'updated',
            $oldValues,
            $validated,
            $request->input('justification')
        );

        // Handle notifications based on status change
        switch ($validated['status']) {
            case BusinessHierarchy::STATUS_APPROVED:
                $hierarchy->child->notify(new HierarchyLinkApprovedNotification($hierarchy));
                break;
            case BusinessHierarchy::STATUS_REJECTED:
                $hierarchy->child->notify(new HierarchyLinkRejectedNotification($hierarchy));
                break;
            case BusinessHierarchy::STATUS_SEVERED:
                $hierarchy->parent->notify(new HierarchySeveredNotification($hierarchy));
                $hierarchy->child->notify(new HierarchySeveredNotification($hierarchy));
                break;
        }

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship updated successfully.');
    }

    public function destroy(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();
        
        $hierarchy->delete();

        // Log the deletion
        $this->logHierarchyAction($hierarchy, 'deleted', $oldValues, null);

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship deleted successfully.');
    }

    public function approve(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();

        $hierarchy->update([
            'status' => BusinessHierarchy::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        // Log the approval
        $this->logHierarchyAction($hierarchy, 'approved', $oldValues, $hierarchy->toArray());

        // Notify the child business
        $hierarchy->child->notify(new HierarchyLinkApprovedNotification($hierarchy));

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship approved successfully.');
    }

    public function reject(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();

        $hierarchy->update([
            'status' => BusinessHierarchy::STATUS_REJECTED,
        ]);

        // Log the rejection
        $this->logHierarchyAction($hierarchy, 'rejected', $oldValues, $hierarchy->toArray());

        // Notify the child business
        $hierarchy->child->notify(new HierarchyLinkRejectedNotification($hierarchy));

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship rejected successfully.');
    }

    public function suspend(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();

        $hierarchy->update([
            'status' => BusinessHierarchy::STATUS_SUSPENDED,
        ]);

        // Log the suspension
        $this->logHierarchyAction($hierarchy, 'suspended', $oldValues, $hierarchy->toArray());

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Business relationship suspended successfully.');
    }

    public function initiateSever(BusinessHierarchy $hierarchy, Request $request)
    {
        $request->validate([
            'initiated_by' => ['required', Rule::in(['parent', 'child'])],
            'justification' => 'required|string|min:10',
        ]);

        $oldValues = $hierarchy->toArray();

        $hierarchy->initiateSeverRequest($request->input('initiated_by'));

        // Log the sever request
        $this->logHierarchyAction(
            $hierarchy,
            'sever_requested',
            $oldValues,
            $hierarchy->toArray(),
            $request->input('justification')
        );

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Sever request initiated successfully.');
    }

    public function approveSever(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();

        $hierarchy->approveSeverRequest();

        // Log the sever approval
        $this->logHierarchyAction($hierarchy, 'sever_approved', $oldValues, $hierarchy->toArray());

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Sever request approved successfully.');
    }

    public function rejectSever(BusinessHierarchy $hierarchy)
    {
        $oldValues = $hierarchy->toArray();

        $hierarchy->rejectSeverRequest();

        // Log the sever rejection
        $this->logHierarchyAction($hierarchy, 'sever_rejected', $oldValues, $hierarchy->toArray());

        return redirect()
            ->route('admin.business.hierarchy.index')
            ->with('success', 'Sever request rejected successfully.');
    }

    protected function logHierarchyAction($hierarchy, $action, $oldValues = null, $newValues = null, $justification = null)
    {
        $hierarchy->auditLogs()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'justification' => $justification,
        ]);
    }
} 