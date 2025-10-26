<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BusinessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\BusinessCategory;
use App\Models\BusinessHierarchy;
use App\Models\BusinessLoyaltyRule;
use App\Models\BusinessOperatingHour;
use App\Models\BusinessSettings;
use App\Models\BusinessVerificationDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Http\Resources\BusinessResource;

class BusinessController extends Controller
{
    protected $businessService;

    public function __construct(BusinessService $businessService)
    {
        $this->businessService = $businessService;
        $this->middleware('auth:api');
    }

    /**
     * Display a listing of businesses.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Business::query();

        // Apply filters
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('state', 'like', "%{$search}%");
            });
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('is_verified')) {
            $query->where('is_verified', $request->is_verified);
        }

        if ($request->has('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('id', $request->category);
            });
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Load relationships
        $query->with(['categories', 'operating_hours', 'loyalty_rules', 'staff.user', 'reviews.user']);

        // Paginate results
        $businesses = $query->paginate($request->get('per_page', 15));

        return BusinessResource::collection($businesses);
    }

    /**
     * Store a newly created business.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreBusinessRequest $request)
    {
        try {
            DB::beginTransaction();

            $business = $this->businessService->create($request->validated());

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business creation failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create business'], 500);
        }
    }

    /**
     * Display the specified business.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Business $business)
    {
        $business->load(['categories', 'operating_hours', 'loyalty_rules', 'staff.user', 'reviews.user', 'verification_documents']);
        return new BusinessResource($business);
    }

    /**
     * Update the specified business.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateBusinessRequest $request, Business $business)
    {
        try {
            DB::beginTransaction();

            $business = $this->businessService->update($business, $request->validated());

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business update failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update business'], 500);
        }
    }

    /**
     * Remove the specified business.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Business $business)
    {
        try {
            DB::beginTransaction();

            $this->businessService->delete($business);

            DB::commit();

            return response()->json(['message' => 'Business deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business deletion failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete business'], 500);
        }
    }

    /**
     * Get the business hierarchy.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function hierarchy($id)
    {
        $business = Business::findOrFail($id);
        
        $hierarchy = [
            'current' => $business,
            'ancestors' => $business->ancestors,
            'children' => $business->children,
        ];

        return $this->sendResponse($hierarchy, 'Business hierarchy retrieved successfully');
    }

    /**
     * Get business members.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function members($id)
    {
        $business = Business::findOrFail($id);
        
        $members = User::whereHas('businesses', function ($query) use ($id) {
            $query->where('businesses.id', $id);
        })->with(['wallets' => function ($query) use ($id) {
            $query->where('business_id', $id);
        }])->get();

        return $this->sendResponse($members, 'Business members retrieved successfully');
    }

    /**
     * Add a member to the business.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function addMember(Request $request, $id)
    {
        $business = Business::findOrFail($id);
        
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => ['required', Rule::in(['owner', 'manager', 'employee'])],
        ]);

        try {
            DB::beginTransaction();

            // Create user wallet for this business
            $business->wallets()->create([
                'uuid' => Str::uuid(),
                'user_id' => $request->user_id,
                'type' => 'business',
                'balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
            ]);

            DB::commit();

            return $this->sendResponse(null, 'Member added successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error adding member: ' . $e->getMessage());
        }
    }

    /**
     * Remove a member from the business.
     *
     * @param  int  $id
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeMember($id, $userId)
    {
        $business = Business::findOrFail($id);
        
        try {
            DB::beginTransaction();

            // Deactivate user's business wallet
            $business->wallets()
                ->where('user_id', $userId)
                ->update(['status' => 'closed']);

            DB::commit();

            return $this->sendResponse(null, 'Member removed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error removing member: ' . $e->getMessage());
        }
    }

    public function verify(Business $business)
    {
        try {
            DB::beginTransaction();

            $this->businessService->verify($business, auth()->user());

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business verification failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to verify business'], 500);
        }
    }

    public function unverify(Business $business)
    {
        try {
            DB::beginTransaction();

            $this->businessService->unverify($business);

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business unverification failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to unverify business'], 500);
        }
    }

    public function activate($id)
    {
        $business = $this->businessService->activate($id);
        return response()->json([
            'message' => 'Business activation status updated',
            'business' => $business
        ]);
    }

    public function deactivate($id)
    {
        $business = $this->businessService->deactivate($id);
        return response()->json([
            'message' => 'Business activation status updated',
            'business' => $business
        ]);
    }

    public function updateSettings($id)
    {
        $business = $this->businessService->updateSettings($id);
        return response()->json([
            'message' => 'Business settings updated',
            'business' => $business
        ]);
    }

    public function updateOperatingHours(Request $request, Business $business)
    {
        $request->validate([
            'operating_hours' => 'required|array',
            'operating_hours.*.day' => 'required|string|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'operating_hours.*.open_time' => 'required|date_format:H:i',
            'operating_hours.*.close_time' => 'required|date_format:H:i|after:operating_hours.*.open_time',
            'operating_hours.*.is_closed' => 'required|boolean'
        ]);

        try {
            DB::beginTransaction();

            $this->businessService->updateOperatingHours($business, $request->all());

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Operating hours update failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update operating hours'], 500);
        }
    }

    public function getActiveBusinesses()
    {
        $businesses = $this->businessService->getActiveBusinesses();
        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    public function getVerifiedBusinesses()
    {
        $businesses = $this->businessService->getVerifiedBusinesses();
        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    public function getBusinessesByType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $businesses = $this->businessService->getBusinessesByType($request->type);
        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    public function getBusinessesByCategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $businesses = $this->businessService->getBusinessesByCategory($request->category);
        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    public function getNearbyBusinesses(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius' => 'nullable|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $businesses = $this->businessService->getNearbyBusinesses(
            $request->latitude,
            $request->longitude,
            $request->radius ?? 5000
        );

        return response()->json([
            'success' => true,
            'data' => $businesses
        ]);
    }

    public function getWallet($id)
    {
        $wallet = $this->businessService->getWallet($id);
        return response()->json(['wallet' => $wallet]);
    }

    public function getTransactions(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|string|in:credit,debit,transfer',
            'status' => 'sometimes|string|in:pending,completed,failed',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $transactions = $this->businessService->getTransactions($id, $request->all());
        return response()->json(['transactions' => $transactions]);
    }

    public function getMembers($id)
    {
        $members = $this->businessService->getMembers($id);
        return response()->json(['members' => $members]);
    }

    public function updateMemberRole(Request $request, $id, $userId)
    {
        $validator = Validator::make($request->all(), [
            'role' => 'required|string|in:admin,manager,employee',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $member = $this->businessService->updateMemberRole($id, $userId, $request->role);
        return response()->json([
            'message' => 'Member role updated successfully',
            'member' => $member
        ]);
    }

    public function uploadVerificationDocument(Request $request, Business $business)
    {
        $request->validate([
            'type' => 'required|string|in:business_license,tax_certificate,insurance_document,other',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        try {
            DB::beginTransaction();

            $document = $this->businessService->uploadVerificationDocument($business, $request->all());

            DB::commit();

            return response()->json([
                'message' => 'Verification document uploaded successfully',
                'document' => $document
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Verification document upload failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to upload verification document'], 500);
        }
    }

    public function updateLoyaltyRules(Request $request, Business $business)
    {
        $request->validate([
            'loyalty_rules' => 'required|array',
            'loyalty_rules.points_per_currency' => 'required|numeric|min:0',
            'loyalty_rules.minimum_points_redemption' => 'required|integer|min:0',
            'loyalty_rules.points_expiry_days' => 'required|integer|min:0',
            'loyalty_rules.reward_types' => 'required|array',
            'loyalty_rules.reward_types.*' => 'string|in:discount,free_product,free_shipping,cashback'
        ]);

        try {
            DB::beginTransaction();

            $this->businessService->updateLoyaltyRules($business, $request->all());

            DB::commit();

            return new BusinessResource($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Loyalty rules update failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update loyalty rules'], 500);
        }
    }

    public function createHierarchy(Request $request, Business $business)
    {
        $request->validate([
            'child_business_id' => 'required|exists:businesses,id',
            'relationship_type' => 'required|string|in:parent,subsidiary,franchise,partner',
            'settings' => 'nullable|array'
        ]);

        try {
            DB::beginTransaction();

            $childBusiness = Business::findOrFail($request->child_business_id);
            $hierarchy = $this->businessService->createHierarchy($business, $childBusiness, $request->all());

            DB::commit();

            return response()->json([
                'message' => 'Business hierarchy created successfully',
                'hierarchy' => $hierarchy
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business hierarchy creation failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create business hierarchy'], 500);
        }
    }

    public function approveHierarchy(Request $request, Business $business)
    {
        $request->validate([
            'hierarchy_id' => 'required|exists:business_hierarchies,id'
        ]);

        try {
            DB::beginTransaction();

            $hierarchy = $business->hierarchies()->findOrFail($request->hierarchy_id);
            $this->businessService->approveHierarchy($hierarchy, auth()->user());

            DB::commit();

            return response()->json(['message' => 'Business hierarchy approved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business hierarchy approval failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to approve business hierarchy'], 500);
        }
    }

    public function rejectHierarchy(Request $request, Business $business)
    {
        $request->validate([
            'hierarchy_id' => 'required|exists:business_hierarchies,id',
            'reason' => 'required|string|max:255'
        ]);

        try {
            DB::beginTransaction();

            $hierarchy = $business->hierarchies()->findOrFail($request->hierarchy_id);
            $this->businessService->rejectHierarchy($hierarchy, $request->reason);

            DB::commit();

            return response()->json(['message' => 'Business hierarchy rejected successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business hierarchy rejection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to reject business hierarchy'], 500);
        }
    }
} 