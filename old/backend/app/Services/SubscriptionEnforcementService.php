<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Cache;

class SubscriptionEnforcementService
{
    protected $planFeatureService;

    public function __construct(PlanFeatureService $planFeatureService)
    {
        $this->planFeatureService = $planFeatureService;
    }

    /**
     * Check if a business can access a feature
     */
    public function canAccessFeature(Business $business, string $feature): bool
    {
        // Check if business has an active subscription
        if ($business->subscription_status !== 'active') {
            return false;
        }

        // Check if feature is included in the plan
        return $this->planFeatureService->hasFeatureAccess($business, $feature);
    }

    /**
     * Check if a business can perform an action within limits
     */
    public function canPerformAction(Business $business, string $feature, string $action): bool
    {
        // First check if they have access to the feature
        if (!$this->canAccessFeature($business, $feature)) {
            return false;
        }

        // Then check if they've reached the limit
        return !$this->planFeatureService->hasReachedLimit($business, $feature, $action);
    }

    /**
     * Get remaining capacity for a feature
     */
    public function getRemainingCapacity(Business $business, string $feature, string $limit): ?int
    {
        $currentValue = $this->planFeatureService->getCurrentFeatureUsage($business, $feature, $limit);
        $limitValue = $this->planFeatureService->getFeatureLimit($business, $feature, $limit);

        if ($limitValue === null) {
            return null;
        }

        return max(0, $limitValue - $currentValue);
    }

    /**
     * Check if a business can upgrade to a new plan
     */
    public function canUpgradeToPlan(Business $business, SubscriptionPlan $newPlan): bool
    {
        $currentPlan = $business->activeSubscriptionPlan;
        if (!$currentPlan) {
            return true; // No current plan, can upgrade to any plan
        }

        // Check if new plan has all features of current plan
        $currentFeatures = $currentPlan->features ?? [];
        $newFeatures = $newPlan->features ?? [];

        foreach ($currentFeatures as $feature) {
            if (!in_array($feature, $newFeatures)) {
                return false;
            }
        }

        // Check if new plan has higher or equal limits
        $currentLimits = $currentPlan->limits ?? [];
        $newLimits = $newPlan->limits ?? [];

        foreach ($currentLimits as $feature => $limits) {
            if (!isset($newLimits[$feature])) {
                return false;
            }

            foreach ($limits as $limit => $value) {
                if (!isset($newLimits[$feature][$limit]) || $newLimits[$feature][$limit] < $value) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Check if a business can downgrade to a new plan
     */
    public function canDowngradeToPlan(Business $business, SubscriptionPlan $newPlan): bool
    {
        $currentPlan = $business->activeSubscriptionPlan;
        if (!$currentPlan) {
            return false; // No current plan, cannot downgrade
        }

        // Check if current usage would exceed new plan limits
        $newLimits = $newPlan->limits ?? [];

        foreach ($newLimits as $feature => $limits) {
            foreach ($limits as $limit => $value) {
                $currentUsage = $this->planFeatureService->getCurrentFeatureUsage($business, $feature, $limit);
                if ($currentUsage > $value) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get features that would be lost on downgrade
     */
    public function getFeaturesLostOnDowngrade(Business $business, SubscriptionPlan $newPlan): array
    {
        $currentPlan = $business->activeSubscriptionPlan;
        if (!$currentPlan) {
            return [];
        }

        $lostFeatures = [];
        $currentFeatures = $currentPlan->features ?? [];
        $newFeatures = $newPlan->features ?? [];

        foreach ($currentFeatures as $feature) {
            if (!in_array($feature, $newFeatures)) {
                $lostFeatures[] = $feature;
            }
        }

        return $lostFeatures;
    }

    /**
     * Get limits that would be reduced on downgrade
     */
    public function getReducedLimitsOnDowngrade(Business $business, SubscriptionPlan $newPlan): array
    {
        $currentPlan = $business->activeSubscriptionPlan;
        if (!$currentPlan) {
            return [];
        }

        $reducedLimits = [];
        $currentLimits = $currentPlan->limits ?? [];
        $newLimits = $newPlan->limits ?? [];

        foreach ($currentLimits as $feature => $limits) {
            if (!isset($newLimits[$feature])) {
                $reducedLimits[$feature] = $limits;
                continue;
            }

            foreach ($limits as $limit => $value) {
                if (!isset($newLimits[$feature][$limit]) || $newLimits[$feature][$limit] < $value) {
                    $reducedLimits[$feature][$limit] = [
                        'current' => $value,
                        'new' => $newLimits[$feature][$limit] ?? 0
                    ];
                }
            }
        }

        return $reducedLimits;
    }

    /**
     * Get cached access control rules
     */
    public function getCachedAccessControlRules(Business $business): array
    {
        $cacheKey = "access_control_rules_{$business->id}";
        
        return Cache::remember($cacheKey, 3600, function () use ($business) {
            $rules = [];
            $features = $this->planFeatureService->getAvailableFeatures();

            foreach ($features as $feature => $config) {
                $rules[$feature] = [
                    'has_access' => $this->canAccessFeature($business, $feature),
                    'limits' => []
                ];

                foreach ($config['limits'] as $limit => $description) {
                    $rules[$feature]['limits'][$limit] = [
                        'can_perform' => $this->canPerformAction($business, $feature, $limit),
                        'remaining' => $this->getRemainingCapacity($business, $feature, $limit)
                    ];
                }
            }

            return $rules;
        });
    }

    /**
     * Clear cached access control rules
     */
    public function clearCachedAccessControlRules(Business $business): void
    {
        $cacheKey = "access_control_rules_{$business->id}";
        Cache::forget($cacheKey);
    }
} 