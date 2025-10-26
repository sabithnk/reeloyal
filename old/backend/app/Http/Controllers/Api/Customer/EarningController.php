<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\EarningResource;
use App\Models\Earning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EarningController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $query = $profile->earnings()
                ->with(['campaign', 'brand'])
                ->latest();

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter by type
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            // Filter by date range
            if ($request->has('start_date')) {
                $query->where('created_at', '>=', $request->start_date);
            }
            if ($request->has('end_date')) {
                $query->where('created_at', '<=', $request->end_date);
            }

            $earnings = $query->paginate(20);

            return $this->sendPaginatedResponse(
                EarningResource::collection($earnings),
                'Earnings retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving earnings: ' . $e->getMessage());
        }
    }

    public function show(Earning $earning)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            if ($earning->influencer_id !== $profile->id) {
                return $this->sendError('Unauthorized access to this earning.');
            }

            $earning->load(['campaign', 'brand']);

            return $this->sendResponse(
                new EarningResource($earning),
                'Earning retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving earning: ' . $e->getMessage());
        }
    }

    public function requestPayout(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $validated = $request->validate([
                'amount' => 'required|numeric|min:1',
                'payment_method' => 'required|string',
                'payment_details' => 'required|array',
            ]);

            $availableBalance = $profile->earnings()
                ->where('status', 'completed')
                ->sum('amount');

            if ($validated['amount'] > $availableBalance) {
                return $this->sendError('Insufficient balance for payout.');
            }

            DB::beginTransaction();

            try {
                $payout = $profile->earnings()->create([
                    'type' => 'payout',
                    'amount' => -$validated['amount'],
                    'status' => 'pending',
                    'payment_method' => $validated['payment_method'],
                    'payment_reference' => null,
                    'notes' => json_encode($validated['payment_details']),
                ]);

                DB::commit();

                return $this->sendResponse(
                    new EarningResource($payout),
                    'Payout request submitted successfully'
                );
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return $this->sendServerError('Error requesting payout: ' . $e->getMessage());
        }
    }

    public function getBalance(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $balance = [
                'available_balance' => $profile->earnings()
                    ->where('status', 'completed')
                    ->sum('amount'),
                'pending_balance' => $profile->earnings()
                    ->where('status', 'pending')
                    ->sum('amount'),
                'total_earned' => $profile->earnings()
                    ->where('type', 'campaign')
                    ->sum('amount'),
                'total_paid' => $profile->earnings()
                    ->where('type', 'payout')
                    ->where('status', 'completed')
                    ->sum('amount'),
            ];

            return $this->sendResponse(
                $balance,
                'Balance retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving balance: ' . $e->getMessage());
        }
    }

    public function getPayoutHistory(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->influencerProfile;

            if (!$profile) {
                return $this->sendError('You need to complete your influencer profile first.');
            }

            $payouts = $profile->earnings()
                ->where('type', 'payout')
                ->with(['campaign', 'brand'])
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                EarningResource::collection($payouts),
                'Payout history retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving payout history: ' . $e->getMessage());
        }
    }
} 