<?php

namespace App\Services;

use App\Models\CommissionRate;
use App\Models\FeeSetting;
use App\Models\Business;
use App\Models\FinancialLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommissionProcessingService
{
    protected $transactionLedgerService;
    protected $referralService;

    public function __construct(
        TransactionLedgerService $transactionLedgerService,
        ReferralService $referralService
    ) {
        $this->transactionLedgerService = $transactionLedgerService;
        $this->referralService = $referralService;
    }

    /**
     * Calculate platform commission for a transaction
     */
    public function calculateCommission(array $transactionDetails): array
    {
        try {
            $business = $transactionDetails['business'];
            $amount = $transactionDetails['amount'];
            $countryId = $transactionDetails['country_id'] ?? null;

            // Get commission rate
            $rate = $this->getCommissionRate(
                $business->business_subcategory_id,
                $business->subscription_plan_id,
                $countryId
            );

            // Calculate total commission
            $totalCommission = $amount * ($rate / 100);

            // Split between MLM pool and Reeloyal
            $mlmPool = $totalCommission * 0.20; // 20% to MLM pool
            $reeloyalShare = $totalCommission * 0.80; // 80% to Reeloyal

            return [
                'success' => true,
                'data' => [
                    'rate' => $rate,
                    'total_commission' => $totalCommission,
                    'mlm_pool' => $mlmPool,
                    'reeloyal_share' => $reeloyalShare,
                    'transaction_id' => $transactionDetails['transaction_id']
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to calculate commission: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to calculate commission: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process MLM distribution
     */
    public function processMLMDistribution(float $mlmPool, int $initiatorId): array
    {
        try {
            DB::beginTransaction();

            // Process MLM distribution through referral service
            $distributionResult = $this->referralService->distributeMLMCommission($initiatorId, $mlmPool);

            // Record in financial ledger
            $ledgerEntry = $this->transactionLedgerService->recordEntry([
                'transaction_id' => 'MLM_' . time(),
                'type' => 'mlm_commission',
                'amount' => $mlmPool,
                'source_entity_type' => 'system',
                'source_entity_id' => 1, // Reeloyal Corporate Wallet
                'destination_entity_type' => 'mlm_pool',
                'destination_entity_id' => 1,
                'status' => 'completed',
                'metadata' => [
                    'initiator_id' => $initiatorId,
                    'distribution' => $distributionResult['data']['distribution']
                ]
            ]);

            DB::commit();

            return [
                'success' => true,
                'data' => [
                    'mlm_pool' => $mlmPool,
                    'distribution' => $distributionResult['data']['distribution'],
                    'ledger_entry' => $ledgerEntry
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to process MLM distribution: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process MLM distribution: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate AXA charge
     */
    public function calculateAXACharge(array $chargeDetails): array
    {
        try {
            // Get AXA charge setting
            $feeSetting = FeeSetting::where('type', 'axa_charge')->first();

            if (!$feeSetting) {
                throw new \Exception('AXA charge setting not found');
            }

            $amount = $feeSetting->amount;
            if ($feeSetting->is_percentage) {
                $amount = $chargeDetails['base_amount'] * ($feeSetting->amount / 100);
            }

            // Apply min/max constraints
            if ($feeSetting->min_amount !== null) {
                $amount = max($amount, $feeSetting->min_amount);
            }
            if ($feeSetting->max_amount !== null) {
                $amount = min($amount, $feeSetting->max_amount);
            }

            return [
                'success' => true,
                'data' => [
                    'amount' => $amount,
                    'transaction_id' => 'AXA_' . time()
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to calculate AXA charge: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to calculate AXA charge: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate wallet top-up fee
     */
    public function calculateTopUpFee(array $topUpDetails): array
    {
        try {
            // Get top-up fee setting
            $feeSetting = FeeSetting::where('type', 'wallet_topup')->first();

            if (!$feeSetting) {
                throw new \Exception('Wallet top-up fee setting not found');
            }

            $feeAmount = $feeSetting->amount;
            if ($feeSetting->is_percentage) {
                $feeAmount = $topUpDetails['amount'] * ($feeSetting->amount / 100);
            }

            // Apply min/max constraints
            if ($feeSetting->min_amount !== null) {
                $feeAmount = max($feeAmount, $feeSetting->min_amount);
            }
            if ($feeSetting->max_amount !== null) {
                $feeAmount = min($feeAmount, $feeSetting->max_amount);
            }

            return [
                'success' => true,
                'data' => [
                    'fee_amount' => $feeAmount,
                    'total_amount' => $topUpDetails['amount'] + $feeAmount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to calculate top-up fee: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to calculate top-up fee: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate payout fee
     */
    public function calculatePayoutFee(array $payoutDetails): array
    {
        try {
            // Get payout fee setting
            $feeSetting = FeeSetting::where('type', 'payout')->first();

            if (!$feeSetting) {
                throw new \Exception('Payout fee setting not found');
            }

            $feeAmount = $feeSetting->amount;
            if ($feeSetting->is_percentage) {
                $feeAmount = $payoutDetails['amount'] * ($feeSetting->amount / 100);
            }

            // Apply min/max constraints
            if ($feeSetting->min_amount !== null) {
                $feeAmount = max($feeAmount, $feeSetting->min_amount);
            }
            if ($feeSetting->max_amount !== null) {
                $feeAmount = min($feeAmount, $feeSetting->max_amount);
            }

            return [
                'success' => true,
                'data' => [
                    'fee_amount' => $feeAmount,
                    'net_amount' => $payoutDetails['amount'] - $feeAmount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to calculate payout fee: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to calculate payout fee: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get commission rate for a business
     */
    protected function getCommissionRate(int $subcategoryId, int $planId, ?int $countryId = null): float
    {
        // Try to get country-specific override
        if ($countryId) {
            $rate = CommissionRate::where('country_id', $countryId)
                ->where('business_subcategory_id', $subcategoryId)
                ->where('subscription_plan_id', $planId)
                ->where('is_override', true)
                ->first();

            if ($rate) {
                return $rate->rate;
            }
        }

        // Get global rate
        $rate = CommissionRate::whereNull('country_id')
            ->where('business_subcategory_id', $subcategoryId)
            ->where('subscription_plan_id', $planId)
            ->where('is_override', false)
            ->first();

        if (!$rate) {
            throw new \Exception('Commission rate not found');
        }

        return $rate->rate;
    }
} 