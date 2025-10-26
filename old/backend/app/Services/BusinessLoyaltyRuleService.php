<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessLoyaltyRule;
use App\Models\BusinessCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class BusinessLoyaltyRuleService extends BaseService
{
    /**
     * Get loyalty rules
     */
    public function getLoyaltyRules(Business $business): array
    {
        try {
            return $business->loyaltyRules()
                ->with('applicableCategories', 'excludedCategories')
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get loyalty rules', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create loyalty rule
     */
    public function createLoyaltyRule(Business $business, array $data): BusinessLoyaltyRule
    {
        try {
            DB::beginTransaction();

            $rule = $business->loyaltyRules()->create([
                'rule_type' => $data['rule_type'],
                'earning_rate' => $data['earning_rate'],
                'minimum_purchase' => $data['minimum_purchase'],
                'maximum_points' => $data['maximum_points'] ?? null,
                'applicable_categories' => $data['applicable_categories'] ?? [],
                'excluded_categories' => $data['excluded_categories'] ?? [],
                'bonus_rules' => $data['bonus_rules'] ?? [],
                'is_active' => $data['is_active'] ?? true,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null
            ]);

            DB::commit();

            return $rule->load('applicableCategories', 'excludedCategories');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create loyalty rule', [
                'business_id' => $business->id,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update loyalty rule
     */
    public function updateLoyaltyRule(BusinessLoyaltyRule $rule, array $data): BusinessLoyaltyRule
    {
        try {
            DB::beginTransaction();

            $rule->update([
                'rule_type' => $data['rule_type'] ?? $rule->rule_type,
                'earning_rate' => $data['earning_rate'] ?? $rule->earning_rate,
                'minimum_purchase' => $data['minimum_purchase'] ?? $rule->minimum_purchase,
                'maximum_points' => $data['maximum_points'] ?? $rule->maximum_points,
                'applicable_categories' => $data['applicable_categories'] ?? $rule->applicable_categories,
                'excluded_categories' => $data['excluded_categories'] ?? $rule->excluded_categories,
                'bonus_rules' => $data['bonus_rules'] ?? $rule->bonus_rules,
                'is_active' => $data['is_active'] ?? $rule->is_active,
                'start_date' => $data['start_date'] ?? $rule->start_date,
                'end_date' => $data['end_date'] ?? $rule->end_date
            ]);

            DB::commit();

            return $rule->load('applicableCategories', 'excludedCategories');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update loyalty rule', [
                'rule_id' => $rule->id,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Delete loyalty rule
     */
    public function deleteLoyaltyRule(BusinessLoyaltyRule $rule): void
    {
        try {
            $rule->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete loyalty rule', [
                'rule_id' => $rule->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate points for purchase
     */
    public function calculatePoints(
        Business $business,
        float $amount,
        ?int $categoryId = null,
        ?int $userId = null
    ): int {
        try {
            $points = 0;
            $rules = $business->loyaltyRules()
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('start_date')
                        ->orWhere('start_date', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                })
                ->get();

            foreach ($rules as $rule) {
                if ($amount < $rule->minimum_purchase) {
                    continue;
                }

                if ($categoryId) {
                    if (!empty($rule->excluded_categories) && in_array($categoryId, $rule->excluded_categories)) {
                        continue;
                    }
                    if (!empty($rule->applicable_categories) && !in_array($categoryId, $rule->applicable_categories)) {
                        continue;
                    }
                }

                $rulePoints = $this->calculateRulePoints($rule, $amount, $userId);
                $points += $rulePoints;

                if ($rule->maximum_points && $points > $rule->maximum_points) {
                    $points = $rule->maximum_points;
                }
            }

            return $points;
        } catch (\Exception $e) {
            Log::error('Failed to calculate points', [
                'business_id' => $business->id,
                'amount' => $amount,
                'category_id' => $categoryId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get applicable rules for category
     */
    public function getApplicableRules(Business $business, int $categoryId): array
    {
        try {
            return $business->loyaltyRules()
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('start_date')
                        ->orWhere('start_date', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now());
                })
                ->where(function ($query) use ($categoryId) {
                    $query->whereJsonLength('applicable_categories', 0)
                        ->orWhereJsonContains('applicable_categories', $categoryId);
                })
                ->whereJsonDoesntContain('excluded_categories', $categoryId)
                ->with('applicableCategories', 'excludedCategories')
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get applicable rules', [
                'business_id' => $business->id,
                'category_id' => $categoryId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate points for a specific rule
     */
    protected function calculateRulePoints(
        BusinessLoyaltyRule $rule,
        float $amount,
        ?int $userId = null
    ): int {
        $points = 0;

        // Calculate base points
        $basePoints = floor($amount * $rule->earning_rate);
        $points += $basePoints;

        // Calculate bonus points
        if (!empty($rule->bonus_rules)) {
            foreach ($rule->bonus_rules as $bonusRule) {
                if ($this->evaluateBonusCondition($bonusRule['condition'], $amount, $userId)) {
                    $points += $bonusRule['points'];
                }
            }
        }

        return $points;
    }

    /**
     * Evaluate bonus condition
     */
    protected function evaluateBonusCondition(string $condition, float $amount, ?int $userId): bool
    {
        // Add more complex condition evaluation logic here
        // For now, just check if amount meets the condition
        if (preg_match('/amount\s*>\s*(\d+)/', $condition, $matches)) {
            return $amount > $matches[1];
        }

        return false;
    }

    /**
     * Get available rewards for a business
     */
    public function getAvailableRewards(Business $business): Collection
    {
        return BusinessLoyaltyRule::where('business_id', $business->id)
            ->where('status', 'active')
            ->where('type', 'reward')
            ->where('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->get()
            ->map(function ($rule) {
                return [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'description' => $rule->description,
                    'points_required' => $rule->points_required,
                    'reward_type' => $rule->reward_type,
                    'reward_value' => $rule->reward_value,
                    'validity_period' => $rule->validity_period,
                    'terms_conditions' => $rule->terms_conditions,
                ];
            });
    }

    /**
     * Get loyalty program details for a business
     */
    public function getLoyaltyProgramDetails(Business $business): array
    {
        $rules = BusinessLoyaltyRule::where('business_id', $business->id)
            ->where('status', 'active')
            ->get();

        $earningRules = $rules->where('type', 'earning')->map(function ($rule) {
            return [
                'id' => $rule->id,
                'name' => $rule->name,
                'description' => $rule->description,
                'points_value' => $rule->points_value,
                'minimum_amount' => $rule->minimum_amount,
                'maximum_points' => $rule->maximum_points,
                'validity_period' => $rule->validity_period,
            ];
        });

        $rewards = $rules->where('type', 'reward')->map(function ($rule) {
            return [
                'id' => $rule->id,
                'name' => $rule->name,
                'description' => $rule->description,
                'points_required' => $rule->points_required,
                'reward_type' => $rule->reward_type,
                'reward_value' => $rule->reward_value,
                'validity_period' => $rule->validity_period,
                'terms_conditions' => $rule->terms_conditions,
            ];
        });

        return [
            'business_id' => $business->id,
            'business_name' => $business->name,
            'earning_rules' => $earningRules,
            'rewards' => $rewards,
            'points_expiry' => $business->loyalty_points_expiry_days ?? 365,
            'minimum_redemption' => $business->minimum_loyalty_points_redemption ?? 100,
        ];
    }

    /**
     * Calculate points for a transaction
     */
    public function calculatePoints(Business $business, float $amount): int
    {
        $rule = BusinessLoyaltyRule::where('business_id', $business->id)
            ->where('type', 'earning')
            ->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->first();

        if (!$rule) {
            return 0;
        }

        $points = floor($amount * $rule->points_value);

        if ($rule->minimum_amount && $amount < $rule->minimum_amount) {
            return 0;
        }

        if ($rule->maximum_points) {
            $points = min($points, $rule->maximum_points);
        }

        return $points;
    }

    /**
     * Validate reward redemption
     */
    public function validateRewardRedemption(BusinessLoyaltyRule $reward, int $points): array
    {
        if ($reward->type !== 'reward') {
            return [
                'valid' => false,
                'message' => 'Invalid reward type',
            ];
        }

        if ($points < $reward->points_required) {
            return [
                'valid' => false,
                'message' => 'Insufficient points for this reward',
            ];
        }

        if ($reward->validity_period && now()->diffInDays($reward->created_at) > $reward->validity_period) {
            return [
                'valid' => false,
                'message' => 'Reward has expired',
            ];
        }

        return [
            'valid' => true,
            'message' => 'Reward is valid for redemption',
        ];
    }
} 