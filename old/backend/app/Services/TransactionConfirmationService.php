<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use App\Models\OfflineTransaction;
use App\Models\WalletTransaction;
use App\Services\WalletOperationService;
use App\Services\LoyaltyService;
use App\Services\ReferralService;
use App\Services\GamificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class TransactionConfirmationService extends BaseService
{
    protected $walletOperationService;
    protected $loyaltyService;
    protected $referralService;
    protected $gamificationService;

    public function __construct(
        WalletOperationService $walletOperationService,
        LoyaltyService $loyaltyService,
        ReferralService $referralService,
        GamificationService $gamificationService
    ) {
        $this->walletOperationService = $walletOperationService;
        $this->loyaltyService = $loyaltyService;
        $this->referralService = $referralService;
        $this->gamificationService = $gamificationService;
    }

    /**
     * Handle manual transaction confirmation
     */
    public function handleManualConfirmation($businessId, array $data)
    {
        try {
            DB::beginTransaction();

            // Validate business
            $business = Business::findOrFail($businessId);
            if (!$business->is_active) {
                throw new Exception('Business is not active');
            }

            // Find customer
            $customer = $this->findCustomerByIdentifier($data['customer_identifier']);
            if (!$customer) {
                throw new Exception('Customer not found');
            }

            // Create offline transaction record
            $transaction = OfflineTransaction::create([
                'business_id' => $businessId,
                'customer_id' => $customer->id,
                'amount' => $data['amount'],
                'type' => 'manual',
                'status' => 'completed',
                'created_by' => auth()->id()
            ]);

            // Calculate commission
            $commission = $this->calculateCommission($data['amount']);

            // Process loyalty points
            $this->loyaltyService->awardPointsForPurchase(
                $customer->id,
                $businessId,
                $data['amount']
            );

            // Process referral commission
            $this->referralService->processTransactionCommission(
                $customer->id,
                $businessId,
                $data['amount'],
                $commission
            );

            // Process gamification
            $this->gamificationService->processPurchaseForGamification(
                $customer->id,
                $transaction->id,
                $data['amount'],
                $businessId
            );

            DB::commit();

            return [
                'transaction' => $transaction,
                'customer' => $customer,
                'points_earned' => $this->calculateEstimatedPoints($transaction)
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling manual confirmation: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle QR scan confirmation
     */
    public function handleQrScanConfirmation($businessId, array $data)
    {
        try {
            DB::beginTransaction();

            // Validate business
            $business = Business::findOrFail($businessId);
            if (!$business->is_active) {
                throw new Exception('Business is not active');
            }

            // Parse QR data
            $customerId = $this->parseQrData($data['qr_data']);
            if (!$customerId) {
                throw new Exception('Invalid QR code data');
            }

            // Find customer
            $customer = User::findOrFail($customerId);
            if (!$customer->is_active) {
                throw new Exception('Customer account is not active');
            }

            // Create offline transaction record
            $transaction = OfflineTransaction::create([
                'business_id' => $businessId,
                'customer_id' => $customer->id,
                'amount' => $data['amount'],
                'type' => 'qr_scan',
                'status' => 'completed',
                'created_by' => auth()->id()
            ]);

            // Calculate commission
            $commission = $this->calculateCommission($data['amount']);

            // Process loyalty points
            $this->loyaltyService->awardPointsForPurchase(
                $customer->id,
                $businessId,
                $data['amount']
            );

            // Process referral commission
            $this->referralService->processTransactionCommission(
                $customer->id,
                $businessId,
                $data['amount'],
                $commission
            );

            // Process gamification
            $this->gamificationService->processPurchaseForGamification(
                $customer->id,
                $transaction->id,
                $data['amount'],
                $businessId
            );

            DB::commit();

            return [
                'transaction' => $transaction,
                'customer' => $customer,
                'points_earned' => $this->calculateEstimatedPoints($transaction)
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling QR scan confirmation: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle POS API transaction
     */
    public function handlePosTransaction($businessId, array $data)
    {
        try {
            DB::beginTransaction();

            // Validate business and API key
            $business = Business::findOrFail($businessId);
            if (!$business->is_active) {
                throw new Exception('Business is not active');
            }

            if (!$this->validatePosApiKey($business, $data['pos_auth_token'])) {
                throw new Exception('Invalid POS API key');
            }

            // Find customer
            $customer = $this->findCustomerByIdentifier($data['customer_pseudo_id']);
            if (!$customer) {
                throw new Exception('Customer not found');
            }

            // Create offline transaction record
            $transaction = OfflineTransaction::create([
                'business_id' => $businessId,
                'customer_id' => $customer->id,
                'amount' => $data['amount'],
                'type' => 'pos',
                'status' => 'completed',
                'external_transaction_id' => $data['transaction_id_from_pos'],
                'created_by' => auth()->id()
            ]);

            // Calculate commission
            $commission = $this->calculateCommission($data['amount']);

            // Process loyalty points
            $this->loyaltyService->awardPointsForPurchase(
                $customer->id,
                $businessId,
                $data['amount']
            );

            // Process referral commission
            $this->referralService->processTransactionCommission(
                $customer->id,
                $businessId,
                $data['amount'],
                $commission
            );

            // Process gamification
            $this->gamificationService->processPurchaseForGamification(
                $customer->id,
                $transaction->id,
                $data['amount'],
                $businessId
            );

            DB::commit();

            return [
                'transaction' => $transaction,
                'points_awarded' => $this->calculateEstimatedPoints($transaction)
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling POS transaction: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle POS API loyalty redemption
     */
    public function handlePosLoyaltyRedemption($businessId, array $data)
    {
        try {
            DB::beginTransaction();

            // Validate business and API key
            $business = Business::findOrFail($businessId);
            if (!$business->is_active) {
                throw new Exception('Business is not active');
            }

            if (!$this->validatePosApiKey($business, $data['pos_auth_token'])) {
                throw new Exception('Invalid POS API key');
            }

            // Find customer
            $customer = $this->findCustomerByIdentifier($data['customer_pseudo_id']);
            if (!$customer) {
                throw new Exception('Customer not found');
            }

            // Validate loyalty points
            $wallet = $customer->getWalletForBusiness($businessId);
            if (!$wallet || $wallet->balance < $data['points_to_redeem']) {
                throw new Exception('Insufficient loyalty points');
            }

            // Debit loyalty points
            $this->walletOperationService->debit(
                $wallet->id,
                $data['points_to_redeem'],
                'POS redemption',
                WalletTransaction::TYPE_REDEMPTION
            );

            DB::commit();

            return [
                'redeemed_amount' => $data['points_to_redeem'],
                'remaining_points' => $wallet->balance - $data['points_to_redeem']
            ];

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling POS loyalty redemption: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get customer loyalty balance
     */
    public function getCustomerLoyaltyBalance($businessId, $customerPseudoId)
    {
        try {
            // Validate business and API key
            $business = Business::findOrFail($businessId);
            if (!$business->is_active) {
                throw new Exception('Business is not active');
            }

            // Find customer
            $customer = $this->findCustomerByIdentifier($customerPseudoId);
            if (!$customer) {
                throw new Exception('Customer not found');
            }

            // Get wallet
            $wallet = $customer->getWalletForBusiness($businessId);
            if (!$wallet) {
                return [
                    'balance' => 0,
                    'wallet_type' => 'business_loyalty'
                ];
            }

            return [
                'balance' => $wallet->balance,
                'wallet_type' => $wallet->type
            ];

        } catch (Exception $e) {
            Log::error('Error getting customer loyalty balance: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Validate POS API key
     */
    protected function validatePosApiKey(Business $business, $apiKey)
    {
        return $business->pos_api_key === $apiKey;
    }

    /**
     * Calculate estimated points for a transaction
     */
    protected function calculateEstimatedPoints($transaction)
    {
        $business = Business::findOrFail($transaction->business_id);
        $loyaltyProgram = $business->loyaltyProgram;

        if (!$loyaltyProgram) {
            return null;
        }

        $pointsRate = $loyaltyProgram->points_rate ?? config('loyalty.default_points_rate', 1);
        $points = round($transaction->amount * $pointsRate);

        return [
            'amount' => $points,
            'wallet_type' => $loyaltyProgram->wallet_type ?? 'universal'
        ];
    }

    /**
     * Find customer by identifier (mobile or pseudo ID)
     */
    protected function findCustomerByIdentifier($identifier)
    {
        return User::where('mobile', $identifier)
            ->orWhere('pseudo_id', $identifier)
            ->first();
    }

    /**
     * Parse QR code data to get customer ID
     */
    protected function parseQrData($qrData)
    {
        // Implementation depends on QR code format
        // Example: "customer:123" -> returns "123"
        if (preg_match('/^customer:(\d+)$/', $qrData, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Calculate commission for a transaction
     */
    protected function calculateCommission($amount)
    {
        $commissionRate = config('marketplace.commission_rate', 0.05); // 5% default
        return $amount * $commissionRate;
    }
} 