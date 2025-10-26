<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\FinancialLedger;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MembershipBillingService
{
    protected $notificationService;
    protected $transactionLedgerService;

    public function __construct(
        NotificationService $notificationService,
        TransactionLedgerService $transactionLedgerService
    ) {
        $this->notificationService = $notificationService;
        $this->transactionLedgerService = $transactionLedgerService;
    }

    /**
     * Record a membership payment
     */
    public function recordMembershipPayment(Business $business, float $amount, string $transactionId): array
    {
        try {
            DB::beginTransaction();

            // Update business subscription status
            $business->subscription_status = 'active';
            $business->subscription_expires_at = Carbon::now()->addYear();
            $business->save();

            // Record in financial ledger
            $ledgerEntry = $this->transactionLedgerService->recordEntry([
                'transaction_id' => $transactionId,
                'type' => 'membership_fee',
                'amount' => $amount,
                'source_entity_type' => 'business',
                'source_entity_id' => $business->id,
                'destination_entity_type' => 'system',
                'destination_entity_id' => 1, // Reeloyal Corporate Wallet
                'status' => 'completed',
                'metadata' => [
                    'plan_id' => $business->subscription_plan_id,
                    'period' => 'yearly',
                    'expires_at' => $business->subscription_expires_at
                ]
            ]);

            // Send confirmation notification
            $this->notificationService->sendMembershipPaymentConfirmation($business, $amount);

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'business' => $business,
                    'ledger_entry' => $ledgerEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to record membership payment: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to record membership payment: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process membership renewal
     */
    public function processRenewal(Business $business): array
    {
        try {
            DB::beginTransaction();

            // Get subscription plan
            $plan = SubscriptionPlan::findOrFail($business->subscription_plan_id);

            // Update subscription dates
            $business->subscription_expires_at = Carbon::now()->addYear();
            $business->save();

            // Record in financial ledger
            $ledgerEntry = $this->transactionLedgerService->recordEntry([
                'transaction_id' => 'RENEWAL_' . time(),
                'type' => 'membership_renewal',
                'amount' => $plan->yearly_fee,
                'source_entity_type' => 'business',
                'source_entity_id' => $business->id,
                'destination_entity_type' => 'system',
                'destination_entity_id' => 1, // Reeloyal Corporate Wallet
                'status' => 'completed',
                'metadata' => [
                    'plan_id' => $plan->id,
                    'period' => 'yearly',
                    'expires_at' => $business->subscription_expires_at
                ]
            ]);

            // Send renewal confirmation
            $this->notificationService->sendMembershipRenewalConfirmation($business, $plan->yearly_fee);

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'business' => $business,
                    'ledger_entry' => $ledgerEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process membership renewal: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process membership renewal: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Handle lapsed membership
     */
    public function handleLapsedMembership(Business $business): array
    {
        try {
            DB::beginTransaction();

            // Update business status
            $business->subscription_status = 'lapsed';
            $business->save();

            // Record in financial ledger
            $ledgerEntry = $this->transactionLedgerService->recordEntry([
                'transaction_id' => 'LAPSED_' . time(),
                'type' => 'membership_lapsed',
                'amount' => 0,
                'source_entity_type' => 'business',
                'source_entity_id' => $business->id,
                'destination_entity_type' => 'system',
                'destination_entity_id' => 1, // Reeloyal Corporate Wallet
                'status' => 'completed',
                'metadata' => [
                    'plan_id' => $business->subscription_plan_id,
                    'lapsed_at' => Carbon::now()
                ]
            ]);

            // Send lapsed notification
            $this->notificationService->sendMembershipLapsedNotification($business);

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'business' => $business,
                    'ledger_entry' => $ledgerEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to handle lapsed membership: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to handle lapsed membership: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send renewal reminders
     */
    public function sendRenewalReminders(): array
    {
        try {
            $reminderDays = [30, 7, 1]; // Days before expiry to send reminders
            $now = Carbon::now();
            $results = [];

            foreach ($reminderDays as $days) {
                $expiryDate = $now->copy()->addDays($days);
                
                $businesses = Business::where('subscription_status', 'active')
                    ->where('subscription_expires_at', '<=', $expiryDate)
                    ->where('subscription_expires_at', '>', $now)
                    ->get();

                foreach ($businesses as $business) {
                    $this->notificationService->sendMembershipRenewalReminder(
                        $business,
                        $days,
                        $business->subscription_expires_at
                    );

                    $results[] = [
                        'business_id' => $business->id,
                        'days_until_expiry' => $days,
                        'reminder_sent' => true
                    ];
                }
            }

            return [
                'success' => true,
                'data' => $results
            ];
        } catch (\Exception $e) {
            Log::error('Failed to send renewal reminders: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to send renewal reminders: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get membership statistics
     */
    public function getMembershipStatistics(): array
    {
        try {
            $now = Carbon::now();
            $thirtyDaysAgo = $now->copy()->subDays(30);

            $stats = [
                'total_active' => Business::where('subscription_status', 'active')->count(),
                'total_lapsed' => Business::where('subscription_status', 'lapsed')->count(),
                'expiring_soon' => Business::where('subscription_status', 'active')
                    ->where('subscription_expires_at', '<=', $now->copy()->addDays(30))
                    ->count(),
                'revenue_last_30_days' => FinancialLedger::where('type', 'membership_fee')
                    ->where('created_at', '>=', $thirtyDaysAgo)
                    ->sum('amount'),
                'renewals_last_30_days' => FinancialLedger::where('type', 'membership_renewal')
                    ->where('created_at', '>=', $thirtyDaysAgo)
                    ->count()
            ];

            return [
                'success' => true,
                'data' => $stats
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get membership statistics: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to get membership statistics: ' . $e->getMessage()
            ];
        }
    }
} 