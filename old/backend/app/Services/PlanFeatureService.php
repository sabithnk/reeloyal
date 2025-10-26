<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use App\Models\Business;
use Illuminate\Support\Facades\Cache;

class PlanFeatureService
{
    /**
     * Get all available features
     */
    public function getAvailableFeatures(): array
    {
        return [
            'crm' => [
                'name' => 'CRM Access',
                'description' => 'Access to Customer Relationship Management features',
                'limits' => [
                    'max_leads' => 'Maximum number of active leads',
                    'max_users' => 'Maximum number of CRM users'
                ]
            ],
            'digital_presence' => [
                'name' => 'Digital Presence',
                'description' => 'Access to vCard and microsite features',
                'limits' => [
                    'max_vcards' => 'Maximum number of vCards',
                    'max_microsites' => 'Maximum number of microsites'
                ]
            ],
            'loyalty' => [
                'name' => 'Loyalty Program',
                'description' => 'Access to loyalty program features',
                'limits' => [
                    'max_rules' => 'Maximum number of loyalty rules',
                    'max_campaigns' => 'Maximum number of active campaigns'
                ]
            ],
            'analytics' => [
                'name' => 'Analytics',
                'description' => 'Access to analytics features',
                'limits' => [
                    'report_types' => 'Types of reports available',
                    'data_retention' => 'Data retention period in days'
                ]
            ],
            'events' => [
                'name' => 'Events Management',
                'description' => 'Access to event management features',
                'limits' => [
                    'max_events' => 'Maximum number of active events',
                    'max_attendees' => 'Maximum number of attendees per event'
                ]
            ]
        ];
    }

    /**
     * Get default limits for a feature
     */
    public function getDefaultLimits(string $feature): array
    {
        $defaults = [
            'crm' => [
                'max_leads' => 50,
                'max_users' => 2
            ],
            'digital_presence' => [
                'max_vcards' => 1,
                'max_microsites' => 0
            ],
            'loyalty' => [
                'max_rules' => 3,
                'max_campaigns' => 1
            ],
            'analytics' => [
                'report_types' => ['basic'],
                'data_retention' => 30
            ],
            'events' => [
                'max_events' => 1,
                'max_attendees' => 50
            ]
        ];

        return $defaults[$feature] ?? [];
    }

    /**
     * Check if a business has access to a feature
     */
    public function hasFeatureAccess(Business $business, string $feature): bool
    {
        $plan = $business->activeSubscriptionPlan;
        if (!$plan) {
            return false;
        }

        $features = $plan->features ?? [];
        return in_array($feature, $features);
    }

    /**
     * Get a business's limit for a specific feature
     */
    public function getFeatureLimit(Business $business, string $feature, string $limit): ?int
    {
        $plan = $business->activeSubscriptionPlan;
        if (!$plan) {
            return null;
        }

        $limits = $plan->limits ?? [];
        return $limits[$feature][$limit] ?? null;
    }

    /**
     * Check if a business has reached a feature limit
     */
    public function hasReachedLimit(Business $business, string $feature, string $limit): bool
    {
        $currentValue = $this->getCurrentFeatureUsage($business, $feature, $limit);
        $limitValue = $this->getFeatureLimit($business, $feature, $limit);

        if ($limitValue === null) {
            return false;
        }

        return $currentValue >= $limitValue;
    }

    /**
     * Get current usage of a feature
     */
    public function getCurrentFeatureUsage(Business $business, string $feature, string $limit): int
    {
        switch ($feature) {
            case 'crm':
                switch ($limit) {
                    case 'max_leads':
                        return $business->crmLeads()->count();
                    case 'max_users':
                        return $business->crmUsers()->count();
                }
                break;

            case 'digital_presence':
                switch ($limit) {
                    case 'max_vcards':
                        return $business->vCards()->count();
                    case 'max_microsites':
                        return $business->microsites()->count();
                }
                break;

            case 'loyalty':
                switch ($limit) {
                    case 'max_rules':
                        return $business->loyaltyRules()->count();
                    case 'max_campaigns':
                        return $business->loyaltyCampaigns()->count();
                }
                break;

            case 'events':
                switch ($limit) {
                    case 'max_events':
                        return $business->events()->count();
                    case 'max_attendees':
                        return $business->events()->sum('max_attendees');
                }
                break;
        }

        return 0;
    }

    /**
     * Get feature usage statistics for a business
     */
    public function getFeatureUsageStatistics(Business $business): array
    {
        $statistics = [];
        $features = $this->getAvailableFeatures();

        foreach ($features as $feature => $config) {
            if (!$this->hasFeatureAccess($business, $feature)) {
                continue;
            }

            $statistics[$feature] = [
                'name' => $config['name'],
                'limits' => []
            ];

            foreach ($config['limits'] as $limit => $description) {
                $currentValue = $this->getCurrentFeatureUsage($business, $feature, $limit);
                $limitValue = $this->getFeatureLimit($business, $feature, $limit);

                $statistics[$feature]['limits'][$limit] = [
                    'description' => $description,
                    'current_value' => $currentValue,
                    'limit_value' => $limitValue,
                    'percentage_used' => $limitValue ? ($currentValue / $limitValue) * 100 : 0
                ];
            }
        }

        return $statistics;
    }

    /**
     * Validate plan features and limits
     */
    public function validatePlanFeatures(SubscriptionPlan $plan): array
    {
        $errors = [];
        $availableFeatures = $this->getAvailableFeatures();

        // Validate features
        if (!empty($plan->features)) {
            foreach ($plan->features as $feature) {
                if (!isset($availableFeatures[$feature])) {
                    $errors[] = "Invalid feature: {$feature}";
                }
            }
        }

        // Validate limits
        if (!empty($plan->limits)) {
            foreach ($plan->limits as $feature => $limits) {
                if (!isset($availableFeatures[$feature])) {
                    $errors[] = "Invalid feature in limits: {$feature}";
                    continue;
                }

                foreach ($limits as $limit => $value) {
                    if (!isset($availableFeatures[$feature]['limits'][$limit])) {
                        $errors[] = "Invalid limit for {$feature}: {$limit}";
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Get cached plan features
     */
    public function getCachedPlanFeatures(SubscriptionPlan $plan): array
    {
        $cacheKey = "plan_features_{$plan->id}";
        
        return Cache::remember($cacheKey, 3600, function () use ($plan) {
            return [
                'features' => $plan->features ?? [],
                'limits' => $plan->limits ?? []
            ];
        });
    }

    /**
     * Clear cached plan features
     */
    public function clearCachedPlanFeatures(SubscriptionPlan $plan): void
    {
        $cacheKey = "plan_features_{$plan->id}";
        Cache::forget($cacheKey);
    }
} 