<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Str;
use App\Models\BusinessLoyaltyWallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\PayoutRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;

class WalletService extends BaseService
{
    public function __construct(Wallet $model)
    {
        parent::__construct($model);
    }

    public function create(array $data): Wallet
    {
        $data['uuid'] = (string) Str::uuid();
        return parent::create($data);
    }

    public function createForUser(User $user, string $type): Wallet
    {
        return $this->create([
            'user_id' => $user->id,
            'type' => $type,
            'balance' => 0,
            'currency' => 'USD',
            'status' => 'active'
        ]);
    }

    public function createForBusiness(Business $business, string $type): Wallet
    {
        return $this->create([
            'business_id' => $business->id,
            'type' => $type,
            'balance' => 0,
            'currency' => 'USD',
            'status' => 'active'
        ]);
    }

    public function update(Model $wallet, array $data): bool
    {
        return parent::update($wallet, $data);
    }

    public function activate(Wallet $wallet): bool
    {
        return $this->update($wallet, ['status' => 'active']);
    }

    public function freeze(Wallet $wallet): bool
    {
        return $this->update($wallet, ['status' => 'frozen']);
    }

    public function close(Wallet $wallet): bool
    {
        return $this->update($wallet, ['status' => 'closed']);
    }

    public function getBalance(Wallet $wallet): float
    {
        return $wallet->balance;
    }

    public function getTransactions(Wallet $wallet)
    {
        return $wallet->transactions()->orderBy('created_at', 'desc')->get();
    }

    /**
     * Add points to a loyalty wallet
     */
    public function addPoints(
        BusinessLoyaltyWallet $wallet,
        int $points,
        string $type,
        array $metadata = []
    ): array {
        try {
            DB::beginTransaction();

            $wallet->balance += $points;
            $wallet->total_earned += $points;
            $wallet->last_transaction_at = now();
            $wallet->save();

            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'earn',
                'points' => $points,
                'balance_before' => $wallet->balance - $points,
                'balance_after' => $wallet->balance,
                'transaction_type' => $type,
                'metadata' => $metadata,
                'expires_at' => $this->calculateExpiryDate($wallet->business_id),
            ]);

            DB::commit();

            return [
                'success' => true,
                'message' => 'Points added successfully',
                'data' => [
                    'transaction' => $transaction,
                    'new_balance' => $wallet->balance,
                ],
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Error adding points: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Redeem points from a loyalty wallet
     */
    public function redeemPoints(
        BusinessLoyaltyWallet $wallet,
        int $points,
        string $type,
        array $metadata = []
    ): array {
        try {
            DB::beginTransaction();

            if ($wallet->balance < $points) {
                return [
                    'success' => false,
                    'message' => 'Insufficient points balance',
                ];
            }

            $wallet->balance -= $points;
            $wallet->total_redeemed += $points;
            $wallet->last_transaction_at = now();
            $wallet->save();

            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'redeem',
                'points' => $points,
                'balance_before' => $wallet->balance + $points,
                'balance_after' => $wallet->balance,
                'transaction_type' => $type,
                'metadata' => $metadata,
            ]);

            DB::commit();

            return [
                'success' => true,
                'message' => 'Points redeemed successfully',
                'data' => [
                    'transaction' => $transaction,
                    'new_balance' => $wallet->balance,
                ],
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Error redeeming points: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get points expiration details for a wallet
     */
    public function getPointsExpirationDetails(BusinessLoyaltyWallet $wallet): array
    {
        $expiringPoints = WalletTransaction::where('wallet_id', $wallet->id)
            ->where('type', 'earn')
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->get()
            ->groupBy(function ($transaction) {
                return $transaction->expires_at->format('Y-m');
            })
            ->map(function ($transactions) {
                return [
                    'month' => $transactions->first()->expires_at->format('F Y'),
                    'points' => $transactions->sum('points'),
                    'expires_at' => $transactions->first()->expires_at,
                ];
            })
            ->values();

        return [
            'total_balance' => $wallet->balance,
            'expiring_points' => $expiringPoints,
            'next_expiry' => $expiringPoints->first(),
        ];
    }

    /**
     * Process points expiration
     */
    public function processPointsExpiration(): void
    {
        $expiredTransactions = WalletTransaction::where('type', 'earn')
            ->where('expires_at', '<=', now())
            ->whereDoesntHave('wallet', function ($query) {
                $query->where('balance', 0);
            })
            ->get();

        foreach ($expiredTransactions as $transaction) {
            $wallet = $transaction->wallet;
            $expiredPoints = min($transaction->points, $wallet->balance);

            if ($expiredPoints > 0) {
                $this->redeemPoints(
                    $wallet,
                    $expiredPoints,
                    'expire',
                    [
                        'original_transaction_id' => $transaction->id,
                        'expiry_date' => $transaction->expires_at,
                    ]
                );
            }
        }
    }

    /**
     * Calculate expiry date for points
     */
    private function calculateExpiryDate(int $businessId): Carbon
    {
        $business = \App\Models\Business::find($businessId);
        $expiryDays = $business->loyalty_points_expiry_days ?? 365;
        return now()->addDays($expiryDays);
    }

    /**
     * Create a new wallet for a user
     */
    public function createWallet(User $user, string $type, ?int $businessId = null, array $settings = []): Wallet
    {
        return DB::transaction(function () use ($user, $type, $businessId, $settings) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'type' => $type,
                'business_id' => $businessId,
                'balance' => 0,
                'currency' => config('app.currency', 'USD'),
                'settings' => $settings,
                'is_active' => true,
                'last_activity_at' => now()
            ]);

            Log::info('Wallet created', [
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => $type,
                'business_id' => $businessId
            ]);

            return $wallet;
        });
    }

    /**
     * Credit amount to a wallet
     */
    public function credit(Wallet $wallet, float $amount, string $referenceType, int $referenceId, ?string $description = null, array $metadata = [], ?User $createdBy = null): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $description, $metadata, $createdBy) {
            // Create transaction record
            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_CREDIT,
                'amount' => $amount,
                'balance_after' => $wallet->balance + $amount,
                'currency' => $wallet->currency,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $createdBy?->id,
                'description' => $description,
                'metadata' => $metadata
            ]);

            // Update wallet balance
            $wallet->updateBalance($amount, 'credit');

            Log::info('Wallet credited', [
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'transaction_id' => $transaction->id
            ]);

            return $transaction;
        });
    }

    /**
     * Debit amount from a wallet
     */
    public function debit(Wallet $wallet, float $amount, string $referenceType, int $referenceId, ?string $description = null, array $metadata = [], ?User $createdBy = null): WalletTransaction
    {
        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $description, $metadata, $createdBy) {
            // Check if wallet has sufficient balance
            if ($wallet->balance < $amount) {
                throw new \Exception('Insufficient wallet balance');
            }

            // Create transaction record
            $transaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransaction::TYPE_DEBIT,
                'amount' => $amount,
                'balance_after' => $wallet->balance - $amount,
                'currency' => $wallet->currency,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $createdBy?->id,
                'description' => $description,
                'metadata' => $metadata
            ]);

            // Update wallet balance
            $wallet->updateBalance($amount, 'debit');

            Log::info('Wallet debited', [
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'transaction_id' => $transaction->id
            ]);

            return $transaction;
        });
    }

    /**
     * Transfer amount between wallets
     */
    public function transfer(Wallet $fromWallet, Wallet $toWallet, float $amount, ?string $description = null, array $metadata = [], ?User $createdBy = null): array
    {
        return DB::transaction(function () use ($fromWallet, $toWallet, $amount, $description, $metadata, $createdBy) {
            // Check if source wallet has sufficient balance
            if ($fromWallet->balance < $amount) {
                throw new \Exception('Insufficient wallet balance');
            }

            // Create debit transaction
            $debitTransaction = WalletTransaction::create([
                'wallet_id' => $fromWallet->id,
                'type' => WalletTransaction::TYPE_TRANSFER_OUT,
                'amount' => $amount,
                'balance_after' => $fromWallet->balance - $amount,
                'currency' => $fromWallet->currency,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'reference_type' => 'wallet_transfer',
                'reference_id' => $toWallet->id,
                'related_wallet_id' => $toWallet->id,
                'created_by' => $createdBy?->id,
                'description' => $description,
                'metadata' => $metadata
            ]);

            // Create credit transaction
            $creditTransaction = WalletTransaction::create([
                'wallet_id' => $toWallet->id,
                'type' => WalletTransaction::TYPE_TRANSFER_IN,
                'amount' => $amount,
                'balance_after' => $toWallet->balance + $amount,
                'currency' => $toWallet->currency,
                'status' => WalletTransaction::STATUS_COMPLETED,
                'reference_type' => 'wallet_transfer',
                'reference_id' => $fromWallet->id,
                'related_wallet_id' => $fromWallet->id,
                'created_by' => $createdBy?->id,
                'description' => $description,
                'metadata' => $metadata
            ]);

            // Update wallet balances
            $fromWallet->updateBalance($amount, 'debit');
            $toWallet->updateBalance($amount, 'credit');

            Log::info('Wallet transfer completed', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amount,
                'debit_transaction_id' => $debitTransaction->id,
                'credit_transaction_id' => $creditTransaction->id
            ]);

            return [
                'debit_transaction' => $debitTransaction,
                'credit_transaction' => $creditTransaction
            ];
        });
    }

    /**
     * Create a payout request
     */
    public function createPayoutRequest(Wallet $wallet, float $amount, string $paymentMethod, array $paymentDetails, ?string $notes = null): PayoutRequest
    {
        return DB::transaction(function () use ($wallet, $amount, $paymentMethod, $paymentDetails, $notes) {
            // Check if wallet has sufficient balance
            if ($wallet->balance < $amount) {
                throw new \Exception('Insufficient wallet balance');
            }

            // Create payout request
            $payoutRequest = PayoutRequest::create([
                'user_id' => $wallet->user_id,
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'currency' => $wallet->currency,
                'status' => PayoutRequest::STATUS_PENDING,
                'payment_method' => $paymentMethod,
                'payment_details' => $paymentDetails,
                'notes' => $notes
            ]);

            // Debit the amount from wallet
            $this->debit(
                $wallet,
                $amount,
                'payout_request',
                $payoutRequest->id,
                'Payout request created',
                ['payment_method' => $paymentMethod]
            );

            Log::info('Payout request created', [
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'payout_request_id' => $payoutRequest->id
            ]);

            return $payoutRequest;
        });
    }

    /**
     * Get wallet transaction history
     */
    public function getTransactionHistory(Wallet $wallet, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = $wallet->transactions();

        if (isset($filters['type'])) {
            $query->ofType($filters['type']);
        }

        if (isset($filters['status'])) {
            $query->ofStatus($filters['status']);
        }

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get payout request history
     */
    public function getPayoutHistory(Wallet $wallet, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        $query = $wallet->payoutRequests();

        if (isset($filters['status'])) {
            $query->ofStatus($filters['status']);
        }

        if (isset($filters['payment_method'])) {
            $query->ofPaymentMethod($filters['payment_method']);
        }

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return $query->latest()->paginate($filters['per_page'] ?? 15);
    }
} 