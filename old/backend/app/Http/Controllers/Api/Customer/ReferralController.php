<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\ReferralTree;
use App\Models\ReferralReward;
use App\Models\ReferralDispute;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReferralController extends Controller
{
    protected $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    /**
     * Get user's referral code
     */
    public function getReferralCode(Request $request)
    {
        try {
            $user = $request->user();
            $referralCode = $user->referralCode;

            if (!$referralCode) {
                $referralCode = $this->referralService->createReferralCode($user);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'referral_code' => $referralCode->code
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get referral code',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's referral statistics
     */
    public function getStats(Request $request)
    {
        try {
            $user = $request->user();
            $stats = $this->referralService->getUserReferralStats($user);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'statistics' => $stats
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get referral statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's referral tree
     */
    public function getReferralTree(Request $request)
    {
        try {
            $user = $request->user();

            // Get main app referrals
            $mainAppReferrals = ReferralTree::where('referrer_id', $user->id)
                ->where('type', ReferralTree::TYPE_MAIN_APP)
                ->with(['user' => function ($query) {
                    $query->select('id', 'name', 'pseudo_id', 'is_verified');
                }])
                ->get()
                ->map(function ($tree) {
                    return [
                        'user' => [
                            'id' => $tree->user->id,
                            'name' => $tree->user->name,
                            'pseudo_id' => $tree->user->pseudo_id,
                            'is_verified' => $tree->user->is_verified
                        ],
                        'level' => $tree->level,
                        'is_verified' => $tree->is_verified,
                        'is_mlm_eligible' => $tree->is_mlm_eligible,
                        'created_at' => $tree->created_at
                    ];
                });

            // Get business-specific referrals
            $businessReferrals = ReferralTree::where('referrer_id', $user->id)
                ->where('type', ReferralTree::TYPE_BUSINESS_SPECIFIC)
                ->with(['user' => function ($query) {
                    $query->select('id', 'name', 'pseudo_id');
                }, 'business' => function ($query) {
                    $query->select('id', 'name');
                }])
                ->get()
                ->map(function ($tree) {
                    return [
                        'user' => [
                            'id' => $tree->user->id,
                            'name' => $tree->user->name,
                            'pseudo_id' => $tree->user->pseudo_id
                        ],
                        'business' => [
                            'id' => $tree->business->id,
                            'name' => $tree->business->name
                        ],
                        'level' => $tree->level,
                        'is_verified' => $tree->is_verified,
                        'is_mlm_eligible' => $tree->is_mlm_eligible,
                        'created_at' => $tree->created_at
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => [
                    'main_app_referrals' => $mainAppReferrals,
                    'business_referrals' => $businessReferrals
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get referral tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's referral rewards
     */
    public function getRewards(Request $request)
    {
        try {
            $user = $request->user();
            $rewards = ReferralReward::where('referrer_id', $user->id)
                ->with(['business' => function ($query) {
                    $query->select('id', 'name');
                }])
                ->latest()
                ->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'rewards' => $rewards
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get referral rewards',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a referral dispute
     */
    public function createDispute(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|in:' . implode(',', ReferralDispute::getTypes()),
                'description' => 'required|string|max:1000',
                'evidence' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            $dispute = $this->referralService->createDispute(
                $user,
                $request->type,
                $request->description,
                $request->evidence ?? []
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Dispute created successfully',
                'data' => [
                    'dispute' => $dispute
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's referral disputes
     */
    public function getDisputes(Request $request)
    {
        try {
            $user = $request->user();
            $disputes = ReferralDispute::where('user_id', $user->id)
                ->with(['assignedAdmin' => function ($query) {
                    $query->select('id', 'name');
                }])
                ->latest()
                ->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'disputes' => $disputes
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get disputes',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 