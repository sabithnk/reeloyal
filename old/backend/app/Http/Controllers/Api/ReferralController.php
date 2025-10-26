<?php

namespace App\Http\Controllers\Api;

use App\Models\ReferralTree;
use App\Models\User;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Services\ReferralService;
use Illuminate\Support\Facades\Validator;

class ReferralController extends Controller
{
    protected $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    /**
     * Display a listing of referral trees.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = ReferralTree::query();

        // Apply filters
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('referrer_id')) {
            $query->where('referrer_id', $request->referrer_id);
        }

        if ($request->has('level')) {
            $query->where('level', $request->level);
        }

        // Apply sorting
        $sortField = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Paginate results
        $perPage = $request->get('per_page', 15);
        $referrals = $query->with(['user', 'referrer'])->paginate($perPage);

        return $this->sendResponse($referrals, 'Referral trees retrieved successfully');
    }

    /**
     * Store a new referral relationship.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'referrer_id' => 'required|exists:users,id',
        ]);

        try {
            DB::beginTransaction();

            // Check if user already has a referrer
            if (ReferralTree::where('user_id', $request->user_id)->exists()) {
                return $this->sendError('User already has a referrer');
            }

            // Check if referrer is not the same as user
            if ($request->user_id === $request->referrer_id) {
                return $this->sendError('User cannot refer themselves');
            }

            // Get referrer's level
            $referrerLevel = ReferralTree::where('user_id', $request->referrer_id)
                ->value('level') ?? 0;

            // Create referral relationship
            $referral = ReferralTree::create([
                'uuid' => Str::uuid(),
                'user_id' => $request->user_id,
                'referrer_id' => $request->referrer_id,
                'level' => $referrerLevel + 1,
                'status' => 'active',
            ]);

            DB::commit();

            return $this->sendResponse($referral, 'Referral relationship created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error creating referral relationship: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified referral tree.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $referral = ReferralTree::with(['user', 'referrer'])
            ->findOrFail($id);

        return $this->sendResponse($referral, 'Referral tree retrieved successfully');
    }

    /**
     * Get user's referral network.
     *
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function network($userId)
    {
        $network = ReferralTree::with(['user', 'referrer'])
            ->where('referrer_id', $userId)
            ->get();

        return $this->sendResponse($network, 'Referral network retrieved successfully');
    }

    /**
     * Calculate and distribute referral commission.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function calculateCommission(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
        ]);

        try {
            DB::beginTransaction();

            $transaction = Transaction::with(['wallet.user'])->findOrFail($request->transaction_id);

            // Get referral chain
            $referralChain = ReferralTree::where('user_id', $transaction->wallet->user_id)
                ->with('referrer')
                ->get();

            $commissionRates = [
                1 => 0.05, // 5% for level 1
                2 => 0.03, // 3% for level 2
                3 => 0.02, // 2% for level 3
            ];

            $distributions = [];

            foreach ($referralChain as $referral) {
                if (!isset($commissionRates[$referral->level])) {
                    continue;
                }

                $commission = $transaction->amount * $commissionRates[$referral->level];
                
                // Get referrer's wallet
                $referrerWallet = Wallet::where('user_id', $referral->referrer_id)
                    ->where('type', 'referral')
                    ->first();

                if (!$referrerWallet) {
                    continue;
                }

                // Credit commission to referrer's wallet
                $referrerWallet->credit($commission, 'Referral commission from transaction #' . $transaction->uuid);

                $distributions[] = [
                    'referrer_id' => $referral->referrer_id,
                    'level' => $referral->level,
                    'commission' => $commission,
                ];
            }

            DB::commit();

            return $this->sendResponse($distributions, 'Commission distributed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendError('Error distributing commission: ' . $e->getMessage());
        }
    }

    /**
     * Get referral statistics.
     *
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics($userId)
    {
        try {
            $stats = [
                'total_referrals' => ReferralTree::where('referrer_id', $userId)->count(),
                'active_referrals' => ReferralTree::where('referrer_id', $userId)
                    ->where('status', 'active')
                    ->count(),
                'total_commission' => Transaction::whereHas('wallet', function ($query) use ($userId) {
                    $query->where('user_id', $userId)
                        ->where('type', 'referral');
                })->sum('amount'),
                'referrals_by_level' => ReferralTree::where('referrer_id', $userId)
                    ->select('level', DB::raw('count(*) as count'))
                    ->groupBy('level')
                    ->get(),
            ];

            return $this->sendResponse($stats, 'Referral statistics retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Error retrieving referral statistics: ' . $e->getMessage());
        }
    }

    /**
     * Create a new referral tree
     */
    public function createTree(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'type' => 'required|string|in:mlm,business',
                'business_id' => 'required|exists:businesses,id',
                'parent_id' => 'nullable|exists:referral_trees,id',
                'commission_rate' => 'required|numeric|min:0|max:100',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $tree = $this->referralService->createTree($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Referral tree created successfully',
                'data' => $tree
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating referral tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update an existing referral tree
     */
    public function updateTree(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'type' => 'sometimes|string|in:mlm,business',
                'parent_id' => 'nullable|exists:referral_trees,id',
                'commission_rate' => 'sometimes|numeric|min:0|max:100',
                'is_active' => 'sometimes|boolean',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $tree = $this->referralService->updateTree($id, $request->all());

            return response()->json([
                'success' => true,
                'message' => 'Referral tree updated successfully',
                'data' => $tree
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating referral tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new referral
     */
    public function createReferral(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'tree_id' => 'required|exists:referral_trees,id',
                'referrer_id' => 'required|exists:users,id',
                'referred_id' => 'required|exists:users,id',
                'type' => 'required|string',
                'amount' => 'required|numeric|min:0',
                'status' => 'sometimes|string|in:pending,active,inactive',
                'settings' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            $referral = $this->referralService->createReferral($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Referral created successfully',
                'data' => $referral
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating referral',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process a referral commission
     */
    public function processCommission(Request $request, $referralId)
    {
        try {
            $commission = $this->referralService->processCommission($referralId);

            return response()->json([
                'success' => true,
                'message' => 'Commission processed successfully',
                'data' => $commission
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing commission',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the complete referral tree for a business
     */
    public function getTree($businessId)
    {
        try {
            $tree = $this->referralService->getTree($businessId);

            return response()->json([
                'success' => true,
                'data' => $tree
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving referral tree',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get referral statistics
     */
    public function getStats($businessId)
    {
        try {
            $stats = $this->referralService->getStats($businessId);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving referral statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 