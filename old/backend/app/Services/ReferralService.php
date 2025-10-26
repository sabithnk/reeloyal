<?php

namespace App\Services;

use App\Models\ReferralTree;
use App\Models\Referral;
use App\Models\Commission;
use App\Models\Business;
use App\Models\ReferralReward;
use App\Models\ReferralDispute;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\ReferralCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Models\Transaction;
use App\Models\ReferralEvent;
use App\Models\ReferralLink;
use App\Models\ReferralProgram;
use App\Models\ReferralTier;
use App\Models\UserReferralTier;
use App\Models\WalletTransaction;
use App\Services\WalletOperationService;

class ReferralService extends BaseService
{
    const TYPE_UNIVERSAL = 'universal';

    protected $walletService;
    protected $maxLevel = 10;
    protected $walletOperationService;

    public function __construct(ReferralProgram $model, WalletService $walletService, WalletOperationService $walletOperationService)
    {
        parent::__construct($model);
        $this->walletService = $walletService;
        $this->walletOperationService = $walletOperationService;
    }

    /**
     * Create a new referral tree
     */
    public function createTree(array $data): ReferralTree
    {
        try {
            return DB::transaction(function () use ($data) {
                // Validate business
                $business = Business::findOrFail($data['business_id']);

                // Create the tree
                $tree = ReferralTree::create($data);

                // Update business settings
                $this->updateBusinessSettings($business, $tree);

                return $tree;
            });
        } catch (\Exception $e) {
            Log::error('Error creating referral tree: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing referral tree
     */
    public function updateTree(int $id, array $data): ReferralTree
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $tree = ReferralTree::findOrFail($id);

                // Validate parent if changing
                if (isset($data['parent_id'])) {
                    $this->validateParent($tree, $data['parent_id']);
                }

                $tree->update($data);

                // Update business settings
                $this->updateBusinessSettings($tree->business, $tree);

                return $tree;
            });
        } catch (\Exception $e) {
            Log::error('Error updating referral tree: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create a new referral
     */
    public function createReferral(User $user, $treeType = 'main', $parentId = null, $businessId = null, $metadata = [])
    {
        return DB::transaction(function () use ($user, $treeType, $parentId, $businessId, $metadata) {
            $code = $this->generateCode();
            $level = 1;
            if ($parentId) {
                $parent = Referral::find($parentId);
                $level = $parent ? $parent->level + 1 : 1;
            }
            $referral = Referral::create([
                'user_id' => $user->id,
                'code' => $code,
                'tree_type' => $treeType,
                'parent_id' => $parentId,
                'business_id' => $businessId,
                'level' => $level,
                'status' => 'pending',
                'metadata' => $metadata,
            ]);
            // Add to referral tree
            ReferralTree::create([
                'user_id' => $user->id,
                'tree_type' => $treeType,
                'parent_id' => $parentId ? Referral::find($parentId)->user_id : null,
                'business_id' => $businessId,
                'level' => $level,
            ]);
            return $referral;
        });
    }

    /**
     * Accept a referral (when a user signs up with a code)
     */
    public function acceptReferral(User $referrer, User $referred, $code, $treeType = 'main', $businessId = null)
    {
        return DB::transaction(function () use ($referrer, $referred, $code, $treeType, $businessId) {
            $referral = Referral::where('code', $code)->where('tree_type', $treeType)->firstOrFail();
            $referral->update([
                'referred_user_id' => $referred->id,
                'status' => 'accepted',
            ]);
            // Add referred user to tree
            ReferralTree::create([
                'user_id' => $referred->id,
                'tree_type' => $treeType,
                'parent_id' => $referral->user_id,
                'business_id' => $businessId,
                'level' => $referral->level + 1,
            ]);
            return $referral;
        });
    }

    /**
     * Process a referral commission
     */
    public function processCommission(int $referralId): Commission
    {
        try {
            return DB::transaction(function () use ($referralId) {
                $referral = Referral::findOrFail($referralId);

                if ($referral->status !== 'active') {
                    throw new \Exception('Referral is not active');
                }

                // Distribute commissions
                $referral->distributeCommissions();

                return $referral->commissions()->latest()->first();
            });
        } catch (\Exception $e) {
            Log::error('Error processing commission: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get the complete referral tree for a business
     */
    public function getTree(int $businessId): Collection
    {
        $business = Business::findOrFail($businessId);
        $tree = collect();

        // Get root trees
        $rootTrees = ReferralTree::where('business_id', $businessId)
            ->whereNull('parent_id')
            ->with(['children', 'referrals'])
            ->get();

        $tree->put('roots', $rootTrees);

        // Get all trees
        $allTrees = ReferralTree::where('business_id', $businessId)
            ->with(['parent', 'children', 'referrals'])
            ->get();

        $tree->put('all', $allTrees);

        return $tree;
    }

    /**
     * Get referral statistics
     */
    public function getStats(int $businessId): array
    {
        $stats = [
            'total_referrals' => 0,
            'active_referrals' => 0,
            'total_commission' => 0,
            'pending_commission' => 0,
            'paid_commission' => 0,
            'tree_stats' => []
        ];

        // Get all trees for the business
        $trees = ReferralTree::where('business_id', $businessId)->get();

        foreach ($trees as $tree) {
            $treeStats = [
                'id' => $tree->id,
                'name' => $tree->name,
                'type' => $tree->type,
                'total_referrals' => $tree->referrals()->count(),
                'active_referrals' => $tree->referrals()->where('status', 'active')->count(),
                'total_commission' => $tree->commissions()->sum('amount'),
                'pending_commission' => $tree->commissions()->where('status', 'pending')->sum('amount'),
                'paid_commission' => $tree->commissions()->where('status', 'paid')->sum('amount')
            ];

            $stats['tree_stats'][] = $treeStats;

            // Update overall stats
            $stats['total_referrals'] += $treeStats['total_referrals'];
            $stats['active_referrals'] += $treeStats['active_referrals'];
            $stats['total_commission'] += $treeStats['total_commission'];
            $stats['pending_commission'] += $treeStats['pending_commission'];
            $stats['paid_commission'] += $treeStats['paid_commission'];
        }

        return $stats;
    }

    /**
     * Validate parent tree
     */
    protected function validateParent(ReferralTree $tree, int $parentId): void
    {
        $parent = ReferralTree::findOrFail($parentId);

        // Check for circular reference
        if ($parent->id === $tree->id) {
            throw new \Exception('A tree cannot be its own parent');
        }

        // Check if parent is a descendant
        if ($parent->getDescendants()->contains('id', $tree->id)) {
            throw new \Exception('Parent cannot be a descendant of the tree');
        }

        // Check business compatibility
        if ($parent->business_id !== $tree->business_id) {
            throw new \Exception('Parent tree must belong to the same business');
        }

        // Check type compatibility
        if (!$this->isValidTreeRelationship($parent, $tree)) {
            throw new \Exception('Invalid tree relationship');
        }
    }

    /**
     * Check if a tree relationship is valid
     */
    protected function isValidTreeRelationship(ReferralTree $parent, ReferralTree $child): bool
    {
        // Implement your business rules here
        // For example:
        // - MLM trees can only have MLM children
        // - Business trees can only have business children
        // - Maximum depth check

        $validRelationships = [
            'mlm' => ['mlm'],
            'business' => ['business']
        ];

        return in_array($child->type, $validRelationships[$parent->type] ?? []);
    }

    /**
     * Update business settings based on tree
     */
    protected function updateBusinessSettings(Business $business, ReferralTree $tree): void
    {
        $settings = $business->settings ?? [];
        
        // Update referral settings
        $settings['referral'] = array_merge(
            $settings['referral'] ?? [],
            [
                'tree_id' => $tree->id,
                'tree_type' => $tree->type,
                'commission_rate' => $tree->commission_rate
            ]
        );

        $business->update(['settings' => $settings]);
    }

    /**
     * Distribute rewards up the referral tree (multi-level)
     */
    public function distributeRewards(User $referred, $treeType = 'main', $businessId = null, $amount = 0, $currency = 'USD', $maxLevels = 10)
    {
        $tree = ReferralTree::where('user_id', $referred->id)
            ->where('tree_type', $treeType)
            ->where('business_id', $businessId)
            ->first();
        $current = $tree;
        $level = 1;
        while ($current && $current->parent_id && $level <= $maxLevels) {
            $parentTree = ReferralTree::where('user_id', $current->parent_id)
                ->where('tree_type', $treeType)
                ->where('business_id', $businessId)
                ->first();
            if ($parentTree) {
                $parentUser = User::find($parentTree->user_id);
                // Eligibility check: must have at least 2 verified referrals (example rule)
                $verifiedReferrals = Referral::where('user_id', $parentUser->id)
                    ->where('status', 'accepted')
                    ->count();
                if ($verifiedReferrals >= 2) {
                    // Calculate reward per level (example: fixed or percentage)
                    $rewardAmount = $this->calculateReward($amount, $level);
                    $walletType = WalletType::where('code', 'referral')->first();
                    $wallet = $parentUser->wallets()->firstOrCreate([
                        'wallet_type_id' => $walletType->id,
                    ], [
                        'currency' => $currency,
                        'status' => 'active',
                    ]);
                    $wallet->increment('balance', $rewardAmount);
                    ReferralReward::create([
                        'user_id' => $parentUser->id,
                        'referral_id' => $tree->id,
                        'wallet_id' => $wallet->id,
                        'amount' => $rewardAmount,
                        'currency' => $currency,
                        'status' => 'paid',
                        'metadata' => [
                            'level' => $level,
                            'source_user_id' => $referred->id,
                        ],
                    ]);
                }
                $current = $parentTree;
                $level++;
            } else {
                break;
            }
        }
    }

    /**
     * Calculate reward per level (example: 10% for level 1, 5% for level 2, etc.)
     */
    public function calculateReward($amount, $level)
    {
        $percentages = [1 => 0.10, 2 => 0.05, 3 => 0.03, 4 => 0.02, 5 => 0.01];
        return $amount * ($percentages[$level] ?? 0.005); // Default 0.5% for deeper levels
    }

    /**
     * Visualize the first level of a user's referral tree
     */
    public function getFirstLevelTree(User $user, $treeType = 'main', $businessId = null)
    {
        $children = ReferralTree::where('parent_id', $user->id)
            ->where('tree_type', $treeType)
            ->where('business_id', $businessId)
            ->with('user')
            ->get();
        return $children;
    }

    /**
     * Raise a referral dispute
     */
    public function raiseDispute(User $user, $referralId, $reason)
    {
        return ReferralDispute::create([
            'user_id' => $user->id,
            'referral_id' => $referralId,
            'reason' => $reason,
            'status' => 'open',
        ]);
    }

    /**
     * Fraud check (example: prevent self-referral, bulk signups)
     */
    public function checkFraud(User $user, $code)
    {
        $referral = Referral::where('code', $code)->first();
        if ($referral && $referral->user_id == $user->id) {
            throw new Exception('Self-referral is not allowed');
        }
        // Add more fraud checks as needed
        return true;
    }

    /**
     * Generate a unique referral code
     */
    public function generateCode()
    {
        do {
            $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        } while (Referral::where('code', $code)->exists());
        return $code;
    }

    /**
     * Create referral code for a user or business
     */
    public function createReferralCode($entity)
    {
        try {
            $type = $entity instanceof User ? ReferralCode::TYPE_USER : ReferralCode::TYPE_BUSINESS;
            $businessId = $entity instanceof Business ? $entity->id : null;

            return ReferralCode::create([
                'user_id' => $entity instanceof User ? $entity->id : null,
                'business_id' => $businessId,
                'code' => Str::random(8),
                'type' => $type,
                'is_active' => true
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create referral code', [
                'entity' => $entity,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process a new user registration with referral
     */
    public function processReferral(User $newUser, string $referralCode)
    {
        try {
            DB::beginTransaction();

            // Find the referral code
            $code = ReferralCode::where('code', $referralCode)
                ->where('is_active', true)
                ->first();

            if (!$code) {
                throw new \Exception('Invalid referral code');
            }

            // Create main app referral tree entry
            $referralTree = ReferralTree::create([
                'type' => ReferralTree::TYPE_MAIN_APP,
                'user_id' => $newUser->id,
                'referrer_id' => $code->user_id,
                'level' => 1,
                'is_verified' => false,
                'is_mlm_eligible' => false
            ]);

            // Build upline chain
            $this->buildUplineChain($referralTree);

            // Increment referral code usage
            $code->incrementUsage();

            DB::commit();
            return $referralTree;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process referral', [
                'user' => $newUser,
                'code' => $referralCode,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Build upline chain for a new referral
     */
    protected function buildUplineChain(ReferralTree $referralTree)
    {
        try {
            $currentLevel = 1;
            $currentReferrer = $referralTree->referrer;

            while ($currentLevel < 5 && $currentReferrer) {
                $currentLevel++;

                // Create upline entry
                ReferralTree::create([
                    'type' => $referralTree->type,
                    'user_id' => $referralTree->user_id,
                    'referrer_id' => $currentReferrer->id,
                    'level' => $currentLevel,
                    'is_verified' => false,
                    'is_mlm_eligible' => false
                ]);

                // Get next level referrer
                $nextReferral = ReferralTree::where('type', $referralTree->type)
                    ->where('user_id', $currentReferrer->id)
                    ->first();

                if (!$nextReferral) {
                    break;
                }

                $currentReferrer = $nextReferral->referrer;
            }
        } catch (\Exception $e) {
            Log::error('Failed to build upline chain', [
                'referral_tree' => $referralTree,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Add user to business-specific tree
     */
    public function addToBusinessTree(User $user, Business $business)
    {
        try {
            DB::beginTransaction();

            // Check if user already has a business-specific tree
            $existingTree = ReferralTree::where('type', ReferralTree::TYPE_BUSINESS_SPECIFIC)
                ->where('user_id', $user->id)
                ->where('business_id', $business->id)
                ->first();

            if ($existingTree) {
                return $existingTree;
            }

            // Create business-specific tree entry
            $referralTree = ReferralTree::create([
                'type' => ReferralTree::TYPE_BUSINESS_SPECIFIC,
                'user_id' => $user->id,
                'business_id' => $business->id,
                'level' => 1,
                'is_verified' => false,
                'is_mlm_eligible' => false
            ]);

            // Build upline chain
            $this->buildUplineChain($referralTree);

            DB::commit();
            return $referralTree;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add user to business tree', [
                'user' => $user,
                'business' => $business,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process transaction rewards
     */
    public function processTransactionRewards($transaction)
    {
        try {
            DB::beginTransaction();

            // Get referral tree entries for the transaction user
            $referralTrees = ReferralTree::where('user_id', $transaction->user_id)
                ->where('is_verified', true)
                ->where('is_mlm_eligible', true)
                ->get();

            foreach ($referralTrees as $tree) {
                // Calculate reward amount based on level and type
                $rewardAmount = $this->calculateRewardAmount($transaction, $tree);

                if ($rewardAmount <= 0) {
                    continue;
                }

                // Create reward record
                ReferralReward::create([
                    'type' => $tree->type === ReferralTree::TYPE_MAIN_APP ? 
                        ReferralReward::TYPE_MAIN_APP_MLM : 
                        ReferralReward::TYPE_BUSINESS_SPECIFIC,
                    'user_id' => $tree->referrer_id,
                    'referrer_id' => $tree->referrer_id,
                    'business_id' => $tree->business_id,
                    'transaction_id' => $transaction->id,
                    'amount' => $rewardAmount,
                    'currency' => $transaction->currency,
                    'level' => $tree->level,
                    'status' => ReferralReward::STATUS_PENDING,
                    'wallet_type' => Wallet::TYPE_UNIVERSAL,
                    'metadata' => [
                        'transaction_type' => $transaction->type,
                        'transaction_amount' => $transaction->amount
                    ]
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process transaction rewards', [
                'transaction' => $transaction,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate reward amount based on transaction and referral tree
     */
    protected function calculateRewardAmount($transaction, ReferralTree $tree)
    {
        // Base reward percentage
        $basePercentage = 0.05; // 5%

        // Level-based reduction
        $levelReduction = ($tree->level - 1) * 0.01; // 1% reduction per level
        $finalPercentage = max(0.01, $basePercentage - $levelReduction);

        // Calculate reward amount
        $rewardAmount = $transaction->amount * $finalPercentage;

        // Apply business-specific rules if applicable
        if ($tree->business_id) {
            $business = Business::find($tree->business_id);
            if ($business && isset($business->settings['referral_reward_percentage'])) {
                $businessPercentage = $business->settings['referral_reward_percentage'];
                $rewardAmount = $transaction->amount * ($businessPercentage / 100);
            }
        }

        return round($rewardAmount, 2);
    }

    /**
     * Create a referral dispute
     */
    public function createDispute(User $user, string $type, string $description, array $evidence = [])
    {
        try {
            return ReferralDispute::create([
                'user_id' => $user->id,
                'type' => $type,
                'status' => ReferralDispute::STATUS_PENDING,
                'description' => $description,
                'evidence' => $evidence
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create dispute', [
                'user' => $user,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's referral statistics
     */
    public function getUserReferralStats(User $user)
    {
        try {
            $stats = [
                'total_referrals' => ReferralTree::where('referrer_id', $user->id)->count(),
                'verified_referrals' => ReferralTree::where('referrer_id', $user->id)
                    ->where('is_verified', true)
                    ->count(),
                'total_rewards' => ReferralReward::where('referrer_id', $user->id)
                    ->where('status', ReferralReward::STATUS_COMPLETED)
                    ->sum('amount'),
                'pending_rewards' => ReferralReward::where('referrer_id', $user->id)
                    ->where('status', ReferralReward::STATUS_PENDING)
                    ->sum('amount'),
                'active_disputes' => ReferralDispute::where('user_id', $user->id)
                    ->whereIn('status', [
                        ReferralDispute::STATUS_PENDING,
                        ReferralDispute::STATUS_IN_REVIEW
                    ])
                    ->count()
            ];

            return $stats;
        } catch (\Exception $e) {
            Log::error('Failed to get user referral stats', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function createReferralLink(User $user, ReferralProgram $program)
    {
        try {
            DB::beginTransaction();

            $link = ReferralLink::create([
                'user_id' => $user->id,
                'referral_program_id' => $program->id,
                'code' => ReferralLink::generateUniqueCode(),
                'is_active' => true
            ]);

            $link->url = $link->generateUrl();
            $link->save();

            DB::commit();
            return $link;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create referral link: ' . $e->getMessage());
            throw $e;
        }
    }

    public function trackReferralClick(ReferralLink $link, $ipAddress = null, $userAgent = null)
    {
        try {
            DB::beginTransaction();

            $link->trackClick($ipAddress, $userAgent);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to track referral click: ' . $e->getMessage());
            throw $e;
        }
    }

    public function processReferralConversion(ReferralLink $link, User $referredUser, $eventData = [])
    {
        try {
            DB::beginTransaction();

            if (!$link->program->isActive()) {
                throw new \Exception('Referral program is not active');
            }

            if (!$link->program->validateReferral($link->user, $referredUser)) {
                throw new \Exception('Invalid referral');
            }

            $conversion = $link->trackConversion($referredUser, $eventData);
            if (!$conversion) {
                throw new \Exception('Failed to track conversion');
            }

            // Update user's referral tier if applicable
            $this->updateUserReferralTier($link->user);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process referral conversion: ' . $e->getMessage());
            throw $e;
        }
    }

    public function processReferralReward(ReferralReward $reward)
    {
        try {
            DB::beginTransaction();

            if (!$reward->isApproved()) {
                throw new \Exception('Reward is not approved');
            }

            $success = $reward->processReward();
            if (!$success) {
                throw new \Exception('Failed to process reward');
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process referral reward: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function updateUserReferralTier(User $user)
    {
        $referralCount = ReferralLink::where('user_id', $user->id)
            ->whereHas('events', function ($query) {
                $query->where('event_type', 'conversion');
            })
            ->count();

        $program = ReferralProgram::where('is_active', true)->first();
        if (!$program) {
            return;
        }

        $currentTier = $program->getCurrentTier($user);
        if (!$currentTier) {
            return;
        }

        $userTier = UserReferralTier::updateOrCreate(
            [
                'user_id' => $user->id,
                'referral_tier_id' => $currentTier->id
            ],
            [
                'total_referrals' => $referralCount,
                'achieved_at' => now(),
                'expires_at' => $currentTier->getRewards()['expiry_days'] ?? null
                    ? now()->addDays($currentTier->getRewards()['expiry_days'])
                    : null
            ]
        );

        return $userTier;
    }

    public function getReferralProgramStats(ReferralProgram $program)
    {
        $links = $program->referralLinks;
        $totalClicks = $links->sum('clicks');
        $totalConversions = $links->sum('conversions');
        $conversionRate = $totalClicks > 0 ? ($totalConversions / $totalClicks) * 100 : 0;

        $rewards = ReferralReward::whereHas('event', function ($query) use ($program) {
            $query->whereHas('referralLink', function ($q) use ($program) {
                $q->where('referral_program_id', $program->id);
            });
        })
        ->where('status', 'paid')
        ->sum('amount');

        $pendingRewards = ReferralReward::whereHas('event', function ($query) use ($program) {
            $query->whereHas('referralLink', function ($q) use ($program) {
                $q->where('referral_program_id', $program->id);
            });
        })
        ->where('status', 'pending')
        ->sum('amount');

        return [
            'total_links' => $links->count(),
            'total_clicks' => $totalClicks,
            'total_conversions' => $totalConversions,
            'conversion_rate' => $conversionRate,
            'total_rewards' => $rewards,
            'pending_rewards' => $pendingRewards,
            'active_tiers' => $program->getActiveTiers()->map(function ($tier) {
                return [
                    'name' => $tier->name,
                    'min_referrals' => $tier->min_referrals,
                    'max_referrals' => $tier->max_referrals,
                    'rewards' => $tier->getRewards(),
                    'benefits' => $tier->getBenefits()
                ];
            })
        ];
    }

    /**
     * Reverse transaction commission for refunded orders
     */
    public function reverseTransactionCommission($customerId, $businessId, $amount, $commissionAmount)
    {
        try {
            DB::beginTransaction();

            // Find the referral record
            $referral = Referral::where('customer_id', $customerId)
                ->where('business_id', $businessId)
                ->where('status', 'completed')
                ->latest()
                ->first();

            if (!$referral) {
                throw new Exception('No referral found for this transaction');
            }

            // Calculate commission to reverse
            $commissionToReverse = ($commissionAmount / $amount) * $amount;

            // Reverse commission in referrer's wallet
            $this->walletOperationService->debit(
                $referral->referrer->wallet_id,
                $commissionToReverse,
                'Commission reversal for refunded order',
                WalletTransaction::TYPE_REFUND_ADJUSTMENT
            );

            // Update referral record
            $referral->reversed_commission = $commissionToReverse;
            $referral->reversed_at = now();
            $referral->save();

            DB::commit();

            return true;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error reversing transaction commission: ' . $e->getMessage());
            throw $e;
        }
    }
} 