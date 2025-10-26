<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use App\Services\PlanFeatureService;
use App\Services\SubscriptionEnforcementService;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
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
     * Get current subscription plan details
     */
    public function getMyPlan(): JsonResponse
    {
        $business = auth()->user()->business;
        $plan = $business->activeSubscriptionPlan;

        if (!$plan) {
            return response()->json([
                'status' => 'error',
                'message' => 'No active subscription plan found'
            ], 404);
        }

        $status = $this->subscriptionService->checkSubscriptionStatus($business);

        return response()->json([
            'status' => 'success',
            'data' => [
                'plan' => $plan,
                'subscription_status' => $business->subscription_status,
                'expiry_date' => $business->subscription_expiry_date,
                'days_until_expiry' => $status['data']['days_until_expiry'] ?? null
            ]
        ]);
    }

    /**
     * Get available features and limits for current plan
     */
    public function getMyFeatures(): JsonResponse
    {
        $business = auth()->user()->business;
        $statistics = $this->planFeatureService->getFeatureUsageStatistics($business);

        return response()->json([
            'status' => 'success',
            'data' => $statistics
        ]);
    }

    /**
     * Get available subscription plans
     */
    public function getAvailablePlans(): JsonResponse
    {
        $plans = SubscriptionPlan::where('status', 'active')
            ->where('is_public', true)
            ->get();

        $business = auth()->user()->business;
        $currentPlan = $business->activeSubscriptionPlan;

        // Add upgrade/downgrade eligibility
        $plans->each(function ($plan) use ($business, $currentPlan) {
            $plan->can_upgrade = $currentPlan ? 
                $this->enforcementService->canUpgradeToPlan($business, $plan) : true;
            $plan->can_downgrade = $currentPlan ? 
                $this->enforcementService->canDowngradeToPlan($business, $plan) : false;
        });

        return response()->json([
            'status' => 'success',
            'data' => $plans
        ]);
    }

    /**
     * Renew subscription
     */
    public function renew(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => 'required|string',
            'payment_details' => 'required|array'
        ]);

        $business = auth()->user()->business;
        $result = $this->subscriptionService->processRenewal($business, $validated);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription renewed successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Request plan upgrade
     */
    public function requestUpgrade(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'new_plan_id' => 'required|exists:subscription_plans,id',
            'payment_method' => 'required|string',
            'payment_details' => 'required|array'
        ]);

        $business = auth()->user()->business;
        $newPlan = SubscriptionPlan::findOrFail($validated['new_plan_id']);

        // Check if upgrade is possible
        if (!$this->enforcementService->canUpgradeToPlan($business, $newPlan)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot upgrade to selected plan'
            ], 400);
        }

        $result = $this->subscriptionService->processUpgradeRequest(
            $business,
            $newPlan,
            $validated
        );

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Plan upgrade request processed successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Request plan downgrade
     */
    public function requestDowngrade(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'new_plan_id' => 'required|exists:subscription_plans,id'
        ]);

        $business = auth()->user()->business;
        $newPlan = SubscriptionPlan::findOrFail($validated['new_plan_id']);

        // Check if downgrade is possible
        if (!$this->enforcementService->canDowngradeToPlan($business, $newPlan)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot downgrade to selected plan: Current usage exceeds new plan limits'
            ], 400);
        }

        $result = $this->subscriptionService->processDowngradeRequest($business, $newPlan);

        if (!$result['success']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Plan downgrade request processed successfully',
            'data' => $result['data']
        ]);
    }

    /**
     * Get subscription invoices
     */
    public function getInvoices(Request $request): JsonResponse
    {
        $business = auth()->user()->business;
        $invoices = $business->subscriptionHistory()
            ->with(['plan', 'payment'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => $invoices
        ]);
    }

    /**
     * Get subscription status
     */
    public function getStatus(): JsonResponse
    {
        $business = auth()->user()->business;
        $result = $this->subscriptionService->checkSubscriptionStatus($business);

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