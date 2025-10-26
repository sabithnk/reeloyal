<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionUpgradeRequest;
use App\Models\SubscriptionDowngradeRequest;
use App\Services\FinancialService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    protected $financialService;
    protected $notificationService;

    public function __construct(
        FinancialService $financialService,
        NotificationService $notificationService
    ) {
        $this->financialService = $financialService;
        $this->notificationService = $notificationService;
    }

    /**
     * Assign initial subscription plan to a business
     */
    public function assignInitialPlan(Business $business, SubscriptionPlan $plan, array $paymentDetails): array
    {
        try {
            DB::beginTransaction();

            // Process payment
            $paymentResult = $this->financialService->processMembershipPayment($business, [
                'amount' => $plan->joining_fee + $plan->yearly_fee,
                'reason' => 'Initial subscription payment',
                'payment_details' => $paymentDetails
            ]);

            if (!$paymentResult['success']) {
                throw new \Exception($paymentResult['message']);
            }

            // Update business subscription
            $business->update([
                'active_subscription_plan_id' => $plan->id,
                'subscription_expiry_date' => Carbon::now()->addYear(),
                'subscription_status' => 'active'
            ]);

            // Record subscription history
            SubscriptionHistory::create([
                'business_id' => $business->id,
                'subscription_plan_id' => $plan->id,
                'action' => 'initial',
                'effective_date' => Carbon::now(),
                'expiry_date' => Carbon::now()->addYear(),
                'amount_paid' => $plan->joining_fee + $plan->yearly_fee,
                'payment_id' => $paymentResult['data']['payment_id'],
                'notes' => 'Initial subscription assignment'
            ]);

            DB::commit();

            // Send welcome notification
            $this->notificationService->sendSubscriptionWelcome($business, $plan);

            return [
                'success' => true,
                'message' => 'Initial subscription plan assigned successfully',
                'data' => [
                    'business' => $business,
                    'plan' => $plan,
                    'expiry_date' => $business->subscription_expiry_date
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to assign initial subscription plan: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to assign initial subscription plan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process subscription renewal
     */
    public function processRenewal(Business $business, array $paymentDetails): array
    {
        try {
            DB::beginTransaction();

            $plan = $business->activeSubscriptionPlan;
            if (!$plan) {
                throw new \Exception('No active subscription plan found');
            }

            // Process payment
            $paymentResult = $this->financialService->processMembershipPayment($business, [
                'amount' => $plan->yearly_fee,
                'reason' => 'Subscription renewal payment',
                'payment_details' => $paymentDetails
            ]);

            if (!$paymentResult['success']) {
                throw new \Exception($paymentResult['message']);
            }

            // Update business subscription
            $business->update([
                'subscription_expiry_date' => Carbon::parse($business->subscription_expiry_date)->addYear(),
                'subscription_status' => 'active'
            ]);

            // Record subscription history
            SubscriptionHistory::create([
                'business_id' => $business->id,
                'subscription_plan_id' => $plan->id,
                'action' => 'renewal',
                'previous_plan_id' => $plan->id,
                'effective_date' => Carbon::now(),
                'expiry_date' => $business->subscription_expiry_date,
                'amount_paid' => $plan->yearly_fee,
                'payment_id' => $paymentResult['data']['payment_id'],
                'notes' => 'Subscription renewal'
            ]);

            DB::commit();

            // Send renewal confirmation
            $this->notificationService->sendSubscriptionRenewalConfirmation($business, $plan);

            return [
                'success' => true,
                'message' => 'Subscription renewed successfully',
                'data' => [
                    'business' => $business,
                    'plan' => $plan,
                    'expiry_date' => $business->subscription_expiry_date
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process subscription renewal: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to process subscription renewal: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process subscription upgrade request
     */
    public function processUpgradeRequest(Business $business, SubscriptionPlan $newPlan, array $paymentDetails): array
    {
        try {
            DB::beginTransaction();

            $currentPlan = $business->activeSubscriptionPlan;
            if (!$currentPlan) {
                throw new \Exception('No active subscription plan found');
            }

            // Calculate pro-rated amount
            $remainingDays = Carbon::now()->diffInDays($business->subscription_expiry_date);
            $totalDays = 365;
            $remainingValue = ($currentPlan->yearly_fee / $totalDays) * $remainingDays;
            $proRatedAmount = $newPlan->yearly_fee - $remainingValue;

            // Process payment
            $paymentResult = $this->financialService->processMembershipPayment($business, [
                'amount' => $proRatedAmount,
                'reason' => 'Subscription upgrade payment',
                'payment_details' => $paymentDetails
            ]);

            if (!$paymentResult['success']) {
                throw new \Exception($paymentResult['message']);
            }

            // Create upgrade request
            $upgradeRequest = SubscriptionUpgradeRequest::create([
                'business_id' => $business->id,
                'current_plan_id' => $currentPlan->id,
                'new_plan_id' => $newPlan->id,
                'status' => 'approved',
                'pro_rated_amount' => $proRatedAmount,
                'payment_id' => $paymentResult['data']['payment_id'],
                'effective_date' => Carbon::now(),
                'notes' => 'Upgrade request approved and processed'
            ]);

            // Update business subscription
            $business->update([
                'active_subscription_plan_id' => $newPlan->id,
                'subscription_status' => 'active'
            ]);

            // Record subscription history
            SubscriptionHistory::create([
                'business_id' => $business->id,
                'subscription_plan_id' => $newPlan->id,
                'action' => 'upgrade',
                'previous_plan_id' => $currentPlan->id,
                'effective_date' => Carbon::now(),
                'expiry_date' => $business->subscription_expiry_date,
                'amount_paid' => $proRatedAmount,
                'payment_id' => $paymentResult['data']['payment_id'],
                'notes' => 'Subscription plan upgraded'
            ]);

            DB::commit();

            // Send upgrade confirmation
            $this->notificationService->sendSubscriptionUpgradeConfirmation($business, $currentPlan, $newPlan);

            return [
                'success' => true,
                'message' => 'Subscription upgraded successfully',
                'data' => [
                    'business' => $business,
                    'old_plan' => $currentPlan,
                    'new_plan' => $newPlan,
                    'upgrade_request' => $upgradeRequest
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process subscription upgrade: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to process subscription upgrade: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process subscription downgrade request
     */
    public function processDowngradeRequest(Business $business, SubscriptionPlan $newPlan): array
    {
        try {
            DB::beginTransaction();

            $currentPlan = $business->activeSubscriptionPlan;
            if (!$currentPlan) {
                throw new \Exception('No active subscription plan found');
            }

            // Create downgrade request
            $downgradeRequest = SubscriptionDowngradeRequest::create([
                'business_id' => $business->id,
                'current_plan_id' => $currentPlan->id,
                'new_plan_id' => $newPlan->id,
                'status' => 'approved',
                'effective_date' => $business->subscription_expiry_date,
                'notes' => 'Downgrade request approved'
            ]);

            // Check if downgrade would exceed limits
            if ($downgradeRequest->wouldExceedLimits()) {
                throw new \Exception('Cannot downgrade: Business would exceed new plan limits');
            }

            // Update business subscription (effective at next renewal)
            $business->update([
                'pending_subscription_plan_id' => $newPlan->id,
                'subscription_status' => 'pending_downgrade'
            ]);

            DB::commit();

            // Send downgrade confirmation
            $this->notificationService->sendSubscriptionDowngradeConfirmation($business, $currentPlan, $newPlan);

            return [
                'success' => true,
                'message' => 'Subscription downgrade request processed successfully',
                'data' => [
                    'business' => $business,
                    'old_plan' => $currentPlan,
                    'new_plan' => $newPlan,
                    'downgrade_request' => $downgradeRequest,
                    'effective_date' => $business->subscription_expiry_date
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process subscription downgrade: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to process subscription downgrade: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check subscription status and handle expired subscriptions
     */
    public function checkSubscriptionStatus(Business $business): array
    {
        try {
            if (!$business->subscription_expiry_date) {
                return [
                    'success' => false,
                    'message' => 'No subscription expiry date found'
                ];
            }

            $now = Carbon::now();
            $expiryDate = Carbon::parse($business->subscription_expiry_date);

            if ($now->gt($expiryDate)) {
                // Subscription has expired
                $business->update([
                    'subscription_status' => 'expired'
                ]);

                // Send expiration notification
                $this->notificationService->sendSubscriptionExpiredNotification($business);

                return [
                    'success' => true,
                    'message' => 'Subscription has expired',
                    'data' => [
                        'status' => 'expired',
                        'expiry_date' => $expiryDate
                    ]
                ];
            }

            // Check if renewal is due soon
            $daysUntilExpiry = $now->diffInDays($expiryDate);
            if ($daysUntilExpiry <= 30) {
                // Send renewal reminder
                $this->notificationService->sendSubscriptionRenewalReminder($business, $daysUntilExpiry);
            }

            return [
                'success' => true,
                'message' => 'Subscription is active',
                'data' => [
                    'status' => 'active',
                    'expiry_date' => $expiryDate,
                    'days_until_expiry' => $daysUntilExpiry
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to check subscription status: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to check subscription status: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get subscription statistics
     */
    public function getSubscriptionStatistics(): array
    {
        try {
            $totalBusinesses = Business::count();
            $activeSubscriptions = Business::where('subscription_status', 'active')->count();
            $expiredSubscriptions = Business::where('subscription_status', 'expired')->count();
            $pendingDowngrades = Business::where('subscription_status', 'pending_downgrade')->count();

            $planDistribution = Business::select('active_subscription_plan_id', DB::raw('count(*) as count'))
                ->whereNotNull('active_subscription_plan_id')
                ->groupBy('active_subscription_plan_id')
                ->get();

            $revenueStats = SubscriptionHistory::select(
                DB::raw('SUM(amount_paid) as total_revenue'),
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('AVG(amount_paid) as average_transaction')
            )->first();

            return [
                'success' => true,
                'data' => [
                    'total_businesses' => $totalBusinesses,
                    'active_subscriptions' => $activeSubscriptions,
                    'expired_subscriptions' => $expiredSubscriptions,
                    'pending_downgrades' => $pendingDowngrades,
                    'plan_distribution' => $planDistribution,
                    'revenue_stats' => $revenueStats
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get subscription statistics: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'Failed to get subscription statistics: ' . $e->getMessage()
            ];
        }
    }
} 