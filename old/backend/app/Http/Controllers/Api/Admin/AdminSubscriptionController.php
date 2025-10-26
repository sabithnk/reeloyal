<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use App\Services\PlanFeatureService;
use App\Services\SubscriptionEnforcementService;
use App\Models\SubscriptionPlan;
use App\Models\Business;
use App\Models\SubscriptionUpgradeRequest;
use App\Models\SubscriptionDowngradeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminSubscriptionController extends Controller
{
    protected $subscriptionService;
    protected $planFeatureService;
    protected $enforcementService;

    public function __construct(
        SubscriptionService $subscriptionService,
        PlanFeatureService $planFeatureService,
        SubscriptionEnforcementService $enforcementService
    ) {
        $this->subscriptionService = $subscriptionService;
        $this->planFeatureService = $planFeatureService;
        $this->enforcementService = $enforcementService;
    }

    /**
     * List all subscription plans
     */
    public function getPlans(): JsonResponse
    {
        $plans = SubscriptionPlan::withCount('businesses')
            ->orderBy('yearly_fee')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $plans
        ]);
    }

    /**
     * Create a new subscription plan
     */
    public function createPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'joining_fee' => 'required|numeric|min:0',
            'yearly_fee' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'is_public' => 'required|boolean',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'loyalty_config_flexibility_level' => 'required|in:basic,standard,advanced',
            'features' => 'required|array',
            'limits' => 'required|array'
        ]);

        // Validate features and limits
        $errors = $this->planFeatureService->validatePlanFeatures(new SubscriptionPlan($validated));
        if (!empty($errors)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid plan configuration',
                'errors' => $errors
            ], 422);
        }

        $plan = SubscriptionPlan::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription plan created successfully',
            'data' => $plan
        ]);
    }

    /**
     * Update a subscription plan
     */
    public function updatePlan(Request $request, SubscriptionPlan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'joining_fee' => 'sometimes|required|numeric|min:0',
            'yearly_fee' => 'sometimes|required|numeric|min:0',
            'status' => 'sometimes|required|in:active,inactive',
            'is_public' => 'sometimes|required|boolean',
            'commission_rate' => 'sometimes|required|numeric|min:0|max:100',
            'loyalty_config_flexibility_level' => 'sometimes|required|in:basic,standard,advanced',
            'features' => 'sometimes|required|array',
            'limits' => 'sometimes|required|array'
        ]);

        // Validate features and limits if provided
        if (isset($validated['features']) || isset($validated['limits'])) {
            $errors = $this->planFeatureService->validatePlanFeatures(new SubscriptionPlan($validated));
            if (!empty($errors)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid plan configuration',
                    'errors' => $errors
                ], 422);
            }
        }

        $plan->update($validated);
        $this->planFeatureService->clearCachedPlanFeatures($plan);

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription plan updated successfully',
            'data' => $plan
        ]);
    }

    /**
     * Delete a subscription plan
     */
    public function deletePlan(SubscriptionPlan $plan): JsonResponse
    {
        if ($plan->businesses()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete plan with active subscriptions'
            ], 400);
        }

        $plan->delete();
        $this->planFeatureService->clearCachedPlanFeatures($plan);

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription plan deleted successfully'
        ]);
    }

    /**
     * List businesses and their subscription status
     */
    public function getBusinesses(Request $request): JsonResponse
    {
        $query = Business::with(['activeSubscriptionPlan', 'pendingSubscriptionPlan'])
            ->when($request->status, function ($q, $status) {
                return $q->where('subscription_status', $status);
            })
            ->when($request->plan_id, function ($q, $planId) {
                return $q->where('active_subscription_plan_id', $planId);
            });

        $businesses = $query->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $businesses
        ]);
    }

    /**
     * Get detailed subscription info for a business
     */
    public function getBusinessDetails(Business $business): JsonResponse
    {
        $business->load([
            'activeSubscriptionPlan',
            'pendingSubscriptionPlan',
            'subscriptionHistory' => function ($query) {
                $query->with(['plan', 'payment'])->latest();
            }
        ]);

        $featureStats = $this->planFeatureService->getFeatureUsageStatistics($business);

        return response()->json([
            'status' => 'success',
            'data' => [
                'business' => $business,
                'feature_statistics' => $featureStats
            ]
        ]);
    }

    /**
     * Manually assign a plan to a business
     */
    public function assignPlan(Request $request, Business $business): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'effective_date' => 'required|date',
            'justification' => 'required|string'
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['plan_id']);

        // Check if assignment is possible
        if ($business->subscription_status === 'active') {
            if (!$this->enforcementService->canDowngradeToPlan($business, $plan)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot assign plan: Business would exceed new plan limits'
                ], 400);
            }
        }

        $result = $this->subscriptionService->processDowngradeRequest($business, $plan);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Plan assigned successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Get subscription renewal status overview
     */
    public function getRenewalStatus(): JsonResponse
    {
        $upcomingRenewals = Business::where('subscription_status', 'active')
            ->where('subscription_expiry_date', '>', now())
            ->where('subscription_expiry_date', '<=', now()->addDays(30))
            ->with('activeSubscriptionPlan')
            ->get();

        $expiredSubscriptions = Business::where('subscription_status', 'expired')
            ->with('activeSubscriptionPlan')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'upcoming_renewals' => $upcomingRenewals,
                'expired_subscriptions' => $expiredSubscriptions
            ]
        ]);
    }

    /**
     * Get upgrade/downgrade requests
     */
    public function getUpgradeDowngradeRequests(Request $request): JsonResponse
    {
        $query = SubscriptionUpgradeRequest::with(['business', 'currentPlan', 'newPlan'])
            ->when($request->status, function ($q, $status) {
                return $q->where('status', $status);
            });

        $upgradeRequests = $query->paginate(20);

        $query = SubscriptionDowngradeRequest::with(['business', 'currentPlan', 'newPlan'])
            ->when($request->status, function ($q, $status) {
                return $q->where('status', $status);
            });

        $downgradeRequests = $query->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => [
                'upgrade_requests' => $upgradeRequests,
                'downgrade_requests' => $downgradeRequests
            ]
        ]);
    }

    /**
     * Get subscription statistics
     */
    public function getStatistics(): JsonResponse
    {
        $result = $this->subscriptionService->getSubscriptionStatistics();

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result['data']
        ]);
    }
} 