<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessLoyaltyRule;
use App\Services\BusinessLoyaltyRuleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BusinessLoyaltyRuleController extends Controller
{
    protected $loyaltyRuleService;

    public function __construct(BusinessLoyaltyRuleService $loyaltyRuleService)
    {
        $this->loyaltyRuleService = $loyaltyRuleService;
    }

    /**
     * Get loyalty rules for a business
     */
    public function index(Business $business)
    {
        try {
            $rules = $this->loyaltyRuleService->getLoyaltyRules($business);
            return response()->json(['data' => $rules]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Create a new loyalty rule
     */
    public function store(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'rule_type' => 'required|string|in:' . implode(',', BusinessLoyaltyRule::RULE_TYPES),
            'earning_rate' => 'required|numeric|min:0',
            'minimum_purchase' => 'required|numeric|min:0',
            'maximum_points' => 'nullable|numeric|min:0',
            'applicable_categories' => 'nullable|array',
            'applicable_categories.*' => 'exists:business_categories,id',
            'excluded_categories' => 'nullable|array',
            'excluded_categories.*' => 'exists:business_categories,id',
            'bonus_rules' => 'nullable|array',
            'bonus_rules.*.condition' => 'required|string',
            'bonus_rules.*.points' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $rule = $this->loyaltyRuleService->createLoyaltyRule($business, $request->all());
            return response()->json(['data' => $rule], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update a loyalty rule
     */
    public function update(Request $request, BusinessLoyaltyRule $rule)
    {
        $validator = Validator::make($request->all(), [
            'rule_type' => 'string|in:' . implode(',', BusinessLoyaltyRule::RULE_TYPES),
            'earning_rate' => 'numeric|min:0',
            'minimum_purchase' => 'numeric|min:0',
            'maximum_points' => 'nullable|numeric|min:0',
            'applicable_categories' => 'nullable|array',
            'applicable_categories.*' => 'exists:business_categories,id',
            'excluded_categories' => 'nullable|array',
            'excluded_categories.*' => 'exists:business_categories,id',
            'bonus_rules' => 'nullable|array',
            'bonus_rules.*.condition' => 'required|string',
            'bonus_rules.*.points' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $rule = $this->loyaltyRuleService->updateLoyaltyRule($rule, $request->all());
            return response()->json(['data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a loyalty rule
     */
    public function destroy(BusinessLoyaltyRule $rule)
    {
        try {
            $this->loyaltyRuleService->deleteLoyaltyRule($rule);
            return response()->json(null, 204);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Calculate points for a purchase
     */
    public function calculatePoints(Request $request, Business $business)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0',
            'category_id' => 'nullable|exists:business_categories,id',
            'user_id' => 'nullable|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $points = $this->loyaltyRuleService->calculatePoints(
                $business,
                $request->amount,
                $request->category_id,
                $request->user_id
            );
            return response()->json(['points' => $points]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get applicable rules for a category
     */
    public function getApplicableRules(Business $business, int $categoryId)
    {
        try {
            $rules = $this->loyaltyRuleService->getApplicableRules($business, $categoryId);
            return response()->json(['data' => $rules]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get available rule types
     */
    public function ruleTypes()
    {
        return response()->json(['types' => BusinessLoyaltyRule::RULE_TYPES]);
    }
} 