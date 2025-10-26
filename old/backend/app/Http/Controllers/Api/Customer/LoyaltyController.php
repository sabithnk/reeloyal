<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\BusinessLoyaltyWallet;
use App\Models\BusinessLoyaltyRule;
use App\Models\WalletTransaction;
use App\Models\Business;
use App\Services\WalletService;
use App\Services\BusinessLoyaltyRuleService;
use App\Services\GamificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\LoyaltyProfileResource;
use App\Http\Resources\LoyaltyRewardResource;
use App\Http\Resources\LoyaltyTransactionResource;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyReward;
use App\Models\LoyaltyTransaction;
use Illuminate\Support\Facades\Auth;

class LoyaltyController extends BaseController
{
    protected $walletService;
    protected $loyaltyRuleService;
    protected $gamificationService;

    public function __construct(
        WalletService $walletService,
        BusinessLoyaltyRuleService $loyaltyRuleService,
        GamificationService $gamificationService
    ) {
        $this->walletService = $walletService;
        $this->loyaltyRuleService = $loyaltyRuleService;
        $this->gamificationService = $gamificationService;
    }

    /**
     * Get all loyalty wallets for the authenticated customer
     */
    public function getLoyaltyWallets()
    {
        try {
            $wallets = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->with(['business:id,name,logo'])
                ->get();

            return $this->sendResponse($wallets, 'Loyalty wallets retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty wallets: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty wallets', [], 500);
        }
    }

    /**
     * Get loyalty wallet details for a specific business
     */
    public function getBusinessLoyaltyWallet($businessId)
    {
        try {
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->with(['business:id,name,logo'])
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            return $this->sendResponse($wallet, 'Loyalty wallet retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving business loyalty wallet: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty wallet', [], 500);
        }
    }

    /**
     * Get loyalty transaction history for a specific business wallet
     */
    public function getLoyaltyTransactions($businessId, Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'per_page' => 'sometimes|integer|min:1|max:100',
                'page' => 'sometimes|integer|min:1',
                'type' => 'sometimes|in:earn,redeem,expire',
                'start_date' => 'sometimes|date',
                'end_date' => 'sometimes|date|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            $transactions = WalletTransaction::where('wallet_id', $wallet->id)
                ->when($request->type, function ($query) use ($request) {
                    return $query->where('type', $request->type);
                })
                ->when($request->start_date, function ($query) use ($request) {
                    return $query->whereDate('created_at', '>=', $request->start_date);
                })
                ->when($request->end_date, function ($query) use ($request) {
                    return $query->whereDate('created_at', '<=', $request->end_date);
                })
                ->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 15);

            return $this->sendResponse($transactions, 'Loyalty transactions retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty transactions: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty transactions', [], 500);
        }
    }

    /**
     * Get available loyalty rewards for a specific business
     */
    public function getAvailableRewards($businessId)
    {
        try {
            $business = Business::findOrFail($businessId);
            $rewards = $this->loyaltyRuleService->getAvailableRewards($business);

            return $this->sendResponse($rewards, 'Available rewards retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving available rewards: ' . $e->getMessage());
            return $this->sendError('Error retrieving available rewards', [], 500);
        }
    }

    /**
     * Redeem loyalty points for a reward
     */
    public function redeemPoints(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
                'reward_id' => 'required|exists:business_loyalty_rules,id',
                'points' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            // Get the loyalty wallet
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $request->business_id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                DB::rollBack();
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            // Get the reward
            $reward = BusinessLoyaltyRule::findOrFail($request->reward_id);

            // Validate points
            if ($wallet->balance < $request->points) {
                DB::rollBack();
                return $this->sendError('Insufficient points balance', [], 400);
            }

            // Process redemption
            $result = $this->walletService->redeemPoints(
                $wallet,
                $request->points,
                'reward_redemption',
                [
                    'reward_id' => $reward->id,
                    'reward_name' => $reward->name,
                ]
            );

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            // Record gamification activity
            $this->gamificationService->recordActivity(
                auth()->id(),
                'loyalty_reward_redemption',
                [
                    'business_id' => $request->business_id,
                    'reward_id' => $reward->id,
                    'points' => $request->points,
                ]
            );

            DB::commit();

            return $this->sendResponse($result['data'], 'Points redeemed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error redeeming points: ' . $e->getMessage());
            return $this->sendError('Error redeeming points', [], 500);
        }
    }

    /**
     * Get loyalty program details for a specific business
     */
    public function getLoyaltyProgramDetails($businessId)
    {
        try {
            $business = Business::findOrFail($businessId);
            $program = $this->loyaltyRuleService->getLoyaltyProgramDetails($business);

            return $this->sendResponse($program, 'Loyalty program details retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty program details: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty program details', [], 500);
        }
    }

    /**
     * Get loyalty points summary across all businesses
     */
    public function getLoyaltySummary()
    {
        try {
            $summary = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->with(['business:id,name,logo'])
                ->get()
                ->map(function ($wallet) {
                    return [
                        'business_id' => $wallet->business_id,
                        'business_name' => $wallet->business->name,
                        'business_logo' => $wallet->business->logo,
                        'balance' => $wallet->balance,
                        'total_earned' => $wallet->total_earned,
                        'total_redeemed' => $wallet->total_redeemed,
                        'last_transaction' => $wallet->last_transaction_at,
                    ];
                });

            return $this->sendResponse($summary, 'Loyalty summary retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty summary: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty summary', [], 500);
        }
    }

    /**
     * Get loyalty points expiration details
     */
    public function getPointsExpirationDetails($businessId)
    {
        try {
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            $expirationDetails = $this->walletService->getPointsExpirationDetails($wallet);

            return $this->sendResponse($expirationDetails, 'Points expiration details retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving points expiration details: ' . $e->getMessage());
            return $this->sendError('Error retrieving points expiration details', [], 500);
        }
    }

    public function profile(Request $request)
    {
        try {
            $user = $request->user()->load([
                'loyaltyProgram',
                'loyaltyRewards',
                'loyaltyTransactions',
            ]);

            return $this->sendResponse(
                new LoyaltyProfileResource($user),
                'Loyalty profile retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving loyalty profile: ' . $e->getMessage());
        }
    }

    public function points(Request $request)
    {
        try {
            $user = $request->user();
            $points = $user->loyaltyTransactions()
                ->select(
                    DB::raw('SUM(CASE WHEN type = "earn" THEN points ELSE 0 END) as total_earned'),
                    DB::raw('SUM(CASE WHEN type = "redeem" THEN points ELSE 0 END) as total_redeemed'),
                    DB::raw('SUM(CASE WHEN type = "expire" THEN points ELSE 0 END) as total_expired')
                )
                ->first();

            $currentPoints = $user->loyaltyProgram ? $user->loyaltyProgram->current_points : 0;

            return $this->sendResponse([
                'current_points' => $currentPoints,
                'total_earned' => $points->total_earned ?? 0,
                'total_redeemed' => $points->total_redeemed ?? 0,
                'total_expired' => $points->total_expired ?? 0,
            ], 'Points summary retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving points summary: ' . $e->getMessage());
        }
    }

    public function rewards(Request $request)
    {
        try {
            $rewards = LoyaltyReward::where('status', 'active')
                ->orderBy('points_required')
                ->get();

            return $this->sendResponse(
                LoyaltyRewardResource::collection($rewards),
                'Rewards retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving rewards: ' . $e->getMessage());
        }
    }

    public function redeemReward(Request $request, LoyaltyReward $reward)
    {
        try {
            $user = $request->user();
            $loyaltyProgram = $user->loyaltyProgram;

            if (!$loyaltyProgram) {
                return $this->sendError('You are not enrolled in any loyalty program.');
            }

            if ($loyaltyProgram->current_points < $reward->points_required) {
                return $this->sendError('Insufficient points to redeem this reward.');
            }

            if ($reward->status !== 'active') {
                return $this->sendError('This reward is not available.');
            }

            if ($reward->quantity_available !== null && $reward->quantity_available <= 0) {
                return $this->sendError('This reward is out of stock.');
            }

            DB::beginTransaction();

            try {
                // Create redemption record
                $redemption = $loyaltyProgram->redemptions()->create([
                    'reward_id' => $reward->id,
                    'points_redeemed' => $reward->points_required,
                    'status' => 'pending',
                ]);

                // Deduct points
                $loyaltyProgram->update([
                    'current_points' => $loyaltyProgram->current_points - $reward->points_required,
                ]);

                // Record transaction
                $loyaltyProgram->transactions()->create([
                    'type' => 'redeem',
                    'points' => -$reward->points_required,
                    'reference_id' => $redemption->id,
                    'description' => "Redeemed reward: {$reward->name}",
                ]);

                // Update reward quantity
                if ($reward->quantity_available !== null) {
                    $reward->decrement('quantity_available');
                }

                DB::commit();

                return $this->sendResponse(
                    new LoyaltyRewardResource($reward),
                    'Reward redeemed successfully'
                );
<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\BusinessLoyaltyWallet;
use App\Models\BusinessLoyaltyRule;
use App\Models\WalletTransaction;
use App\Models\Business;
use App\Services\WalletService;
use App\Services\BusinessLoyaltyRuleService;
use App\Services\GamificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LoyaltyController extends BaseController
{
    protected $walletService;
    protected $loyaltyRuleService;
    protected $gamificationService;

    public function __construct(
        WalletService $walletService,
        BusinessLoyaltyRuleService $loyaltyRuleService,
        GamificationService $gamificationService
    ) {
        $this->walletService = $walletService;
        $this->loyaltyRuleService = $loyaltyRuleService;
        $this->gamificationService = $gamificationService;
    }

    /**
     * Get all loyalty wallets for the authenticated customer
     */
    public function getLoyaltyWallets()
    {
        try {
            $wallets = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->with(['business:id,name,logo'])
                ->get();

            return $this->sendResponse($wallets, 'Loyalty wallets retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty wallets: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty wallets', [], 500);
        }
    }

    /**
     * Get loyalty wallet details for a specific business
     */
    public function getBusinessLoyaltyWallet($businessId)
    {
        try {
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->with(['business:id,name,logo'])
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            return $this->sendResponse($wallet, 'Loyalty wallet retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving business loyalty wallet: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty wallet', [], 500);
        }
    }

    /**
     * Get loyalty transaction history for a specific business wallet
     */
    public function getLoyaltyTransactions($businessId, Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'per_page' => 'sometimes|integer|min:1|max:100',
                'page' => 'sometimes|integer|min:1',
                'type' => 'sometimes|in:earn,redeem,expire',
                'start_date' => 'sometimes|date',
                'end_date' => 'sometimes|date|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            $transactions = WalletTransaction::where('wallet_id', $wallet->id)
                ->when($request->type, function ($query) use ($request) {
                    return $query->where('type', $request->type);
                })
                ->when($request->start_date, function ($query) use ($request) {
                    return $query->whereDate('created_at', '>=', $request->start_date);
                })
                ->when($request->end_date, function ($query) use ($request) {
                    return $query->whereDate('created_at', '<=', $request->end_date);
                })
                ->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 15);

            return $this->sendResponse($transactions, 'Loyalty transactions retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty transactions: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty transactions', [], 500);
        }
    }

    /**
     * Get available loyalty rewards for a specific business
     */
    public function getAvailableRewards($businessId)
    {
        try {
            $business = Business::findOrFail($businessId);
            $rewards = $this->loyaltyRuleService->getAvailableRewards($business);

            return $this->sendResponse($rewards, 'Available rewards retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving available rewards: ' . $e->getMessage());
            return $this->sendError('Error retrieving available rewards', [], 500);
        }
    }

    /**
     * Redeem loyalty points for a reward
     */
    public function redeemPoints(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'business_id' => 'required|exists:businesses,id',
                'reward_id' => 'required|exists:business_loyalty_rules,id',
                'points' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation error', $validator->errors(), 422);
            }

            DB::beginTransaction();

            // Get the loyalty wallet
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $request->business_id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                DB::rollBack();
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            // Get the reward
            $reward = BusinessLoyaltyRule::findOrFail($request->reward_id);

            // Validate points
            if ($wallet->balance < $request->points) {
                DB::rollBack();
                return $this->sendError('Insufficient points balance', [], 400);
            }

            // Process redemption
            $result = $this->walletService->redeemPoints(
                $wallet,
                $request->points,
                'reward_redemption',
                [
                    'reward_id' => $reward->id,
                    'reward_name' => $reward->name,
                ]
            );

            if (!$result['success']) {
                DB::rollBack();
                return $this->sendError($result['message'], [], 400);
            }

            // Record gamification activity
            $this->gamificationService->recordActivity(
                auth()->id(),
                'loyalty_reward_redemption',
                [
                    'business_id' => $request->business_id,
                    'reward_id' => $reward->id,
                    'points' => $request->points,
                ]
            );

            DB::commit();

            return $this->sendResponse($result['data'], 'Points redeemed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error redeeming points: ' . $e->getMessage());
            return $this->sendError('Error redeeming points', [], 500);
        }
    }

    /**
     * Get loyalty program details for a specific business
     */
    public function getLoyaltyProgramDetails($businessId)
    {
        try {
            $business = Business::findOrFail($businessId);
            $program = $this->loyaltyRuleService->getLoyaltyProgramDetails($business);

            return $this->sendResponse($program, 'Loyalty program details retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty program details: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty program details', [], 500);
        }
    }

    /**
     * Get loyalty points summary across all businesses
     */
    public function getLoyaltySummary()
    {
        try {
            $summary = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->with(['business:id,name,logo'])
                ->get()
                ->map(function ($wallet) {
                    return [
                        'business_id' => $wallet->business_id,
                        'business_name' => $wallet->business->name,
                        'business_logo' => $wallet->business->logo,
                        'balance' => $wallet->balance,
                        'total_earned' => $wallet->total_earned,
                        'total_redeemed' => $wallet->total_redeemed,
                        'last_transaction' => $wallet->last_transaction_at,
                    ];
                });

            return $this->sendResponse($summary, 'Loyalty summary retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving loyalty summary: ' . $e->getMessage());
            return $this->sendError('Error retrieving loyalty summary', [], 500);
        }
    }

    /**
     * Get loyalty points expiration details
     */
    public function getPointsExpirationDetails($businessId)
    {
        try {
            $wallet = BusinessLoyaltyWallet::where('user_id', auth()->id())
                ->where('business_id', $businessId)
                ->first();

            if (!$wallet) {
                return $this->sendError('Loyalty wallet not found', [], 404);
            }

            $expirationDetails = $this->walletService->getPointsExpirationDetails($wallet);

            return $this->sendResponse($expirationDetails, 'Points expiration details retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Error retrieving points expiration details: ' . $e->getMessage());
            return $this->sendError('Error retrieving points expiration details', [], 500);
        }
    }
} 