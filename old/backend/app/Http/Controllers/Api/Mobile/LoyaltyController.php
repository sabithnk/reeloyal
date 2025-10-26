<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\LoyaltyProgramResource;
use App\Http\Resources\LoyaltyRewardResource;
use App\Http\Resources\LoyaltyTransactionResource;
use App\Models\Business;
use App\Models\LoyaltyMember;
use App\Models\LoyaltyReward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoyaltyController extends BaseController
{
    public function points(Request $request, Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $member = $business->loyaltyMembers()
                ->where('user_id', Auth::id())
                ->first();

            if (!$member) {
                return $this->sendError('You are not a member of this loyalty program');
            }

            $points = [
                'current_points' => $member->points,
                'tier' => [
                    'id' => $member->tier->id,
                    'name' => $member->tier->name,
                    'points_required' => $member->tier->points_required,
                    'benefits' => $member->tier->benefits,
                ],
                'next_tier' => $member->tier->nextTier ? [
                    'id' => $member->tier->nextTier->id,
                    'name' => $member->tier->nextTier->name,
                    'points_required' => $member->tier->nextTier->points_required,
                    'points_needed' => $member->tier->nextTier->points_required - $member->points,
                ] : null,
                'points_expiry' => $member->points_expiry,
                'total_earned' => $member->transactions()
                    ->where('type', 'earn')
                    ->sum('points'),
                'total_redeemed' => $member->transactions()
                    ->where('type', 'redeem')
                    ->sum('points'),
            ];

            return $this->sendResponse(
                $points,
                'Loyalty points retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving loyalty points: ' . $e->getMessage());
        }
    }

    public function rewards(Request $request, Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $member = $business->loyaltyMembers()
                ->where('user_id', Auth::id())
                ->first();

            if (!$member) {
                return $this->sendError('You are not a member of this loyalty program');
            }

            $rewards = $business->loyaltyProgram->rewards()
                ->where('is_active', true)
                ->where('points_required', '<=', $member->points)
                ->where(function ($query) {
                    $query->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>', now());
                })
                ->get();

            return $this->sendResponse(
                LoyaltyRewardResource::collection($rewards),
                'Available rewards retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving rewards: ' . $e->getMessage());
        }
    }

    public function redeemReward(Request $request, Business $business, LoyaltyReward $reward)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $member = $business->loyaltyMembers()
                ->where('user_id', Auth::id())
                ->first();

            if (!$member) {
                return $this->sendError('You are not a member of this loyalty program');
            }

            if (!$reward->is_active) {
                return $this->sendError('This reward is no longer active');
            }

            if ($reward->points_required > $member->points) {
                return $this->sendError('You do not have enough points to redeem this reward');
            }

            if ($reward->expiry_date && $reward->expiry_date < now()) {
                return $this->sendError('This reward has expired');
            }

            DB::beginTransaction();

            // Create redemption record
            $redemption = $member->redemptions()->create([
                'reward_id' => $reward->id,
                'points_used' => $reward->points_required,
                'status' => 'pending',
            ]);

            // Deduct points
            $member->decrement('points', $reward->points_required);

            // Create transaction record
            $member->transactions()->create([
                'type' => 'redeem',
                'points' => $reward->points_required,
                'description' => "Redeemed reward: {$reward->name}",
                'reference_id' => $redemption->id,
                'reference_type' => 'redemption',
            ]);

            DB::commit();

            return $this->sendResponse(
                new LoyaltyRewardResource($reward),
                'Reward redeemed successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendServerError('Error redeeming reward: ' . $e->getMessage());
        }
    }

    public function transactions(Request $request, Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $member = $business->loyaltyMembers()
                ->where('user_id', Auth::id())
                ->first();

            if (!$member) {
                return $this->sendError('You are not a member of this loyalty program');
            }

            $query = $member->transactions();

            // Apply filters
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // Apply sorting
            $query->latest();

            $transactions = $query->paginate(15);

            return $this->sendPaginatedResponse(
                LoyaltyTransactionResource::collection($transactions),
                'Loyalty transactions retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving loyalty transactions: ' . $e->getMessage());
        }
    }

    public function tiers(Request $request, Business $business)
    {
        try {
            if (!$business->has_loyalty_program) {
                return $this->sendError('This business does not have a loyalty program');
            }

            $tiers = $business->loyaltyProgram->tiers()
                ->orderBy('points_required')
                ->get();

            return $this->sendResponse(
                $tiers,
                'Loyalty tiers retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving loyalty tiers: ' . $e->getMessage());
        }
    }
} 