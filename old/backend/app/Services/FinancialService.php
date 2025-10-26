<?php

namespace App\Services;

use App\Models\FinancialLedger;
use App\Models\CommissionRate;
use App\Models\FeeSetting;
use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinancialService
{
    protected $membershipBillingService;
    protected $commissionProcessingService;
    protected $revenueAllocationService;
    protected $transactionLedgerService;
    protected $walletOperationService;
    protected $paymentGatewayService;

    public function __construct(
        MembershipBillingService $membershipBillingService,
        CommissionProcessingService $commissionProcessingService,
        RevenueAllocationService $revenueAllocationService,
        TransactionLedgerService $transactionLedgerService,
        WalletOperationService $walletOperationService,
        PaymentGatewayService $paymentGatewayService
    ) {
        $this->membershipBillingService = $membershipBillingService;
        $this->commissionProcessingService = $commissionProcessingService;
        $this->revenueAllocationService = $revenueAllocationService;
        $this->transactionLedgerService = $transactionLedgerService;
        $this->walletOperationService = $walletOperationService;
        $this->paymentGatewayService = $paymentGatewayService;
    }

    /**
     * Process a business membership payment
     */
    public function processMembershipPayment(Business $business, array $paymentDetails): array
    {
        try {
            DB::beginTransaction();

            // Process payment through gateway
            $paymentResult = $this->paymentGatewayService->processPayment($paymentDetails);

            if (!$paymentResult['success']) {
                throw new \Exception($paymentResult['message']);
            }

            // Record membership payment
            $membershipResult = $this->membershipBillingService->recordMembershipPayment(
                $business,
                $paymentResult['amount'],
                $paymentResult['transaction_id']
            );

            // Allocate revenue to corporate wallet
            $this->revenueAllocationService->allocateToCorporateWallet(
                $paymentResult['amount'],
                'membership_fee',
                $business,
                $paymentResult['transaction_id']
            );

            DB::commit();

            return [
                'success' => true,
                'message' => 'Membership payment processed successfully',
                'data' => $membershipResult
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Membership payment processing failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process membership payment: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process a platform commission
     */
    public function processPlatformCommission(array $transactionDetails): array
    {
        try {
            DB::beginTransaction();

            // Calculate commission
            $commissionResult = $this->commissionProcessingService->calculateCommission($transactionDetails);

            // Process MLM distribution
            $mlmResult = $this->commissionProcessingService->processMLMDistribution(
                $commissionResult['mlm_pool'],
                $transactionDetails['initiator_id']
            );

            // Allocate revenue to corporate wallet
            $this->revenueAllocationService->allocateToCorporateWallet(
                $commissionResult['reeloyal_share'],
                'platform_commission',
                $transactionDetails['business'],
                $transactionDetails['transaction_id']
            );

            DB::commit();

            return [
                'success' => true,
                'message' => 'Platform commission processed successfully',
                'data' => [
                    'commission' => $commissionResult,
                    'mlm_distribution' => $mlmResult
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Platform commission processing failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process platform commission: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process an AXA charge
     */
    public function processAXACharge(Business $business, array $chargeDetails): array
    {
        try {
            DB::beginTransaction();

            // Calculate AXA charge
            $chargeResult = $this->commissionProcessingService->calculateAXACharge($chargeDetails);

            // Deduct from business wallet
            $deductionResult = $this->walletOperationService->deductFromBusinessWallet(
                $business,
                $chargeResult['amount'],
                'axa_charge'
            );

            // Allocate revenue to corporate wallet
            $this->revenueAllocationService->allocateToCorporateWallet(
                $chargeResult['amount'],
                'axa_charge',
                $business,
                $chargeResult['transaction_id']
            );

            DB::commit();

            return [
                'success' => true,
                'message' => 'AXA charge processed successfully',
                'data' => $chargeResult
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('AXA charge processing failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process AXA charge: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process a wallet top-up
     */
    public function processWalletTopUp(User $user, array $topUpDetails): array
    {
        try {
            DB::beginTransaction();

            // Calculate top-up fee
            $feeResult = $this->commissionProcessingService->calculateTopUpFee($topUpDetails);

            // Process payment through gateway
            $paymentResult = $this->paymentGatewayService->processPayment([
                'amount' => $topUpDetails['amount'] + $feeResult['fee_amount'],
                'currency' => $topUpDetails['currency'],
                'payment_method' => $topUpDetails['payment_method']
            ]);

            if (!$paymentResult['success']) {
                throw new \Exception($paymentResult['message']);
            }

            // Credit wallet
            $creditResult = $this->walletOperationService->creditWallet(
                $user,
                $topUpDetails['amount'],
                'top_up'
            );

            // Allocate fee to corporate wallet
            $this->revenueAllocationService->allocateToCorporateWallet(
                $feeResult['fee_amount'],
                'top_up_fee',
                $user,
                $paymentResult['transaction_id']
            );

            DB::commit();

            return [
                'success' => true,
                'message' => 'Wallet top-up processed successfully',
                'data' => [
                    'top_up' => $creditResult,
                    'fee' => $feeResult
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Wallet top-up processing failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process wallet top-up: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process a payout request
     */
    public function processPayoutRequest(User $user, array $payoutDetails): array
    {
        try {
            DB::beginTransaction();

            // Calculate payout fee
            $feeResult = $this->commissionProcessingService->calculatePayoutFee($payoutDetails);

            // Deduct from wallet
            $deductionResult = $this->walletOperationService->deductFromWallet(
                $user,
                $payoutDetails['amount'],
                'payout'
            );

            // Process payout through gateway
            $payoutResult = $this->paymentGatewayService->processPayout([
                'amount' => $payoutDetails['amount'] - $feeResult['fee_amount'],
                'currency' => $payoutDetails['currency'],
                'payout_method' => $payoutDetails['payout_method']
            ]);

            if (!$payoutResult['success']) {
                throw new \Exception($payoutResult['message']);
            }

            // Allocate fee to corporate wallet
            $this->revenueAllocationService->allocateToCorporateWallet(
                $feeResult['fee_amount'],
                'payout_fee',
                $user,
                $payoutResult['transaction_id']
            );

            DB::commit();

            return [
                'success' => true,
                'message' => 'Payout request processed successfully',
                'data' => [
                    'payout' => $payoutResult,
                    'fee' => $feeResult
                ]
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payout request processing failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to process payout request: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get financial summary for an entity
     */
    public function getFinancialSummary($entity): array
    {
        return $this->transactionLedgerService->getEntitySummary($entity);
    }

    /**
     * Get transaction history for an entity
     */
    public function getTransactionHistory($entity, array $filters = []): array
    {
        return $this->transactionLedgerService->getEntityTransactions($entity, $filters);
    }
} 