<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferralTree;
use App\Models\ReferralReward;
use App\Models\ReferralDispute;
use App\Models\User;
use App\Models\Business;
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
     * Get referral statistics
     */
    public function getStats()
    {
        try {
            $stats = [
                'total_referrals' => ReferralTree::count(),
                'verified_referrals' => ReferralTree::where('is_verified', true)->count(),
                'mlm_eligible_users' => ReferralTree::where('is_mlm_eligible', true)->count(),
                'total_rewards' => ReferralReward::where('status', ReferralReward::STATUS_COMPLETED)->sum('amount'),
                'pending_rewards' => ReferralReward::where('status', ReferralReward::STATUS_PENDING)->sum('amount'),
                'active_disputes' => ReferralDispute::whereIn('status', [
                    ReferralDispute::STATUS_PENDING,
                    ReferralDispute::STATUS_IN_REVIEW
                ])->count()
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'statistics' => $stats
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch referral statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get full referral tree
     */
    public function getFullTree(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|in:' . implode(',', ReferralTree::getTypes()),
                'user_id' => 'required|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $trees = ReferralTree::where('type', $request->type)
                ->where('user_id', $request->user_id)
                ->with(['user' => function ($query) {
                    $query->select('id', 'name', 'pseudo_id', 'is_verified');
                }, 'referrer' => function ($query) {
                    $query->select('id', 'name', 'pseudo_id');
                }, 'business' => function ($query) {
                    $query->select('id', 'name');
                }])
                ->get()
                ->map(function ($tree) {
                    return [
                        'id' => $tree->id,
                        'user' => [
                            'id' => $tree->user->id,
                            'name' => $tree->user->name,
                            'pseudo_id' => $tree->user->pseudo_id,
                            'is_verified' => $tree->user->is_verified
                        ],
                        'referrer' => [
                            'id' => $tree->referrer->id,
                            'name' => $tree->referrer->name,
                            'pseudo_id' => $tree->referrer->pseudo_id
                        ],
                        'business' => $tree->business ? [
                            'id' => $tree->business->id,
                            'name' => $tree->business->name
                        ] : null,
                        'level' => $tree->level,
                        'is_verified' => $tree->is_verified,
                        'is_mlm_eligible' => $tree->is_mlm_eligible,
                        'created_at' => $tree->created_at
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => [
                    'trees' => $trees
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch referral tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all referral rewards
     */
    public function getRewards(Request $request)
    {
        try {
            $query = ReferralReward::with(['user' => function ($query) {
                $query->select('id', 'name', 'pseudo_id');
            }, 'referrer' => function ($query) {
                $query->select('id', 'name', 'pseudo_id');
            }, 'business' => function ($query) {
                $query->select('id', 'name');
            }]);

            // Apply filters
            if ($request->has('type')) {
                $query->ofType($request->type);
            }

            if ($request->has('status')) {
                $query->ofStatus($request->status);
            }

            if ($request->has('start_date')) {
                $query->where('created_at', '>=', $request->start_date);
            }

            if ($request->has('end_date')) {
                $query->where('created_at', '<=', $request->end_date);
            }

            $rewards = $query->latest()->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'rewards' => $rewards
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch referral rewards',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all referral disputes
     */
    public function getDisputes(Request $request)
    {
        try {
            $query = ReferralDispute::with(['user' => function ($query) {
                $query->select('id', 'name', 'pseudo_id');
            }, 'assignedAdmin' => function ($query) {
                $query->select('id', 'name');
            }]);

            // Apply filters
            if ($request->has('type')) {
                $query->ofType($request->type);
            }

            if ($request->has('status')) {
                $query->ofStatus($request->status);
            }

            if ($request->has('assigned_to')) {
                $query->where('assigned_to', $request->assigned_to);
            }

            $disputes = $query->latest()->paginate($request->per_page ?? 15);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'disputes' => $disputes
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch disputes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Assign dispute to admin
     */
    public function assignDispute(Request $request, ReferralDispute $dispute)
    {
        try {
            $validator = Validator::make($request->all(), [
                'admin_id' => 'required|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $admin = User::findOrFail($request->admin_id);
            $dispute->assignToAdmin($admin);

            return response()->json([
                'status' => 'success',
                'message' => 'Dispute assigned successfully',
                'data' => [
                    'dispute' => $dispute
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to assign dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve dispute
     */
    public function resolveDispute(Request $request, ReferralDispute $dispute)
    {
        try {
            $validator = Validator::make($request->all(), [
                'resolution_notes' => 'required|string|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $dispute->resolve($request->resolution_notes);

            return response()->json([
                'status' => 'success',
                'message' => 'Dispute resolved successfully',
                'data' => [
                    'dispute' => $dispute
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to resolve dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reject dispute
     */
    public function rejectDispute(Request $request, ReferralDispute $dispute)
    {
        try {
            $validator = Validator::make($request->all(), [
                'resolution_notes' => 'required|string|max:1000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $dispute->reject($request->resolution_notes);

            return response()->json([
                'status' => 'success',
                'message' => 'Dispute rejected successfully',
                'data' => [
                    'dispute' => $dispute
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to reject dispute',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dynamic tree rankings
     */
    public function getDynamicTreeRankings(Request $request)
    {
        try {
            $rankings = ReferralTree::where('type', ReferralTree::TYPE_DYNAMIC)
                ->with(['user' => function ($query) {
                    $query->select('id', 'name', 'pseudo_id', 'type');
                }])
                ->orderByDesc('metadata->score')
                ->limit(20)
                ->get()
                ->map(function ($tree) {
                    return [
                        'user' => [
                            'id' => $tree->user->id,
                            'name' => $tree->user->name,
                            'pseudo_id' => $tree->user->pseudo_id,
                            'type' => $tree->user->type
                        ],
                        'score' => $tree->metadata['score'] ?? 0,
                        'rank' => $tree->metadata['rank'] ?? null,
                        'context' => $tree->metadata['context'] ?? null
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => [
                    'rankings' => $rankings
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch dynamic tree rankings',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 