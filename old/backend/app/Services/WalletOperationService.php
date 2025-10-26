<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WalletType;
use App\Models\User;
use App\Models\Business;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Str;

class WalletOperationService extends BaseService
{
    protected $walletService;

    public function __construct(Wallet $model)
    {
        parent::__construct($model);
        $this->walletService = app(WalletService::class);
    }

    /**
     * Create a new wallet for a user or business
     */
    public function createWallet(User $user = null, Business $business = null, string $typeCode, array $settings = []): Wallet
    {
        return DB::transaction(function () use ($user, $business, $typeCode, $settings) {
            $walletType = WalletType::where('code', $typeCode)->firstOrFail();
            
            $wallet = Wallet::create([
                'user_id' => $user?->id,
                'business_id' => $business?->id,
                'wallet_type_id' => $walletType->id,
                'balance' => 0,
                'currency' => config('app.currency', 'USD'),
                'settings' => array_merge($walletType->rules, $settings),
                'status' => 'active',
                'last_activity_at' => now()
            ]);

            Log::info('Wallet created', [
                'wallet_id' => $wallet->id,
                'user_id' => $user?->id,
                'business_id' => $business?->id,
                'type' => $typeCode
            ]);

            return $wallet;
        });
    }

    /**
     * Credit funds to a wallet
     *
     * @param int $userId
     * @param int $walletId
     * @param float $amount
     * @param string $type
     * @param array $metadata
     * @return WalletTransaction
     * @throws \Exception
     */
    public function credit(int $userId, int $walletId, float $amount, string $type, array $metadata = []): WalletTransaction
    {
        try {
            DB::beginTransaction();

            // Get the wallet
            $wallet = Wallet::findOrFail($walletId);

            // Verify wallet belongs to user
            if ($wallet->user_id !== $userId) {
                throw new \Exception('Wallet does not belong to user');
            }

            // Create transaction
            $transaction = WalletTransaction::create([
                'uuid' => (string) Str::uuid(),
                'wallet_id' => $walletId,
                'user_id' => $userId,
                'type' => 'credit',
                'amount' => $amount,
                'transaction_type' => $type,
                'status' => 'completed',
                'metadata' => $metadata,
                'created_by' => auth()->id()
            ]);

            // Update wallet balance
            $wallet->increment('balance', $amount);

            DB::commit();
            return $transaction;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to credit wallet', [
                'user_id' => $userId,
                'wallet_id' => $walletId,
                'amount' => $amount,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Debit funds from a wallet
     *
     * @param int $userId
     * @param int $walletId
     * @param float $amount
     * @param string $type
     * @param array $metadata
     * @return WalletTransaction
     * @throws \Exception
     */
    public function debit(int $userId, int $walletId, float $amount, string $type, array $metadata = []): WalletTransaction
    {
        try {
            DB::beginTransaction();

            // Get the wallet
            $wallet = Wallet::findOrFail($walletId);

            // Verify wallet belongs to user
            if ($wallet->user_id !== $userId) {
                throw new \Exception('Wallet does not belong to user');
            }

            // Check sufficient balance
            if ($wallet->balance < $amount) {
                throw new \Exception('Insufficient wallet balance');
            }

            // Create transaction
            $transaction = WalletTransaction::create([
                'uuid' => (string) Str::uuid(),
                'wallet_id' => $walletId,
                'user_id' => $userId,
                'type' => 'debit',
                'amount' => $amount,
                'transaction_type' => $type,
                'status' => 'completed',
                'metadata' => $metadata,
                'created_by' => auth()->id()
            ]);

            // Update wallet balance
            $wallet->decrement('balance', $amount);

            DB::commit();
            return $transaction;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to debit wallet', [
                'user_id' => $userId,
                'wallet_id' => $walletId,
                'amount' => $amount,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Transfer funds between wallets
     *
     * @param int $fromUserId
     * @param int $fromWalletId
     * @param int $toUserId
     * @param int $toWalletId
     * @param float $amount
     * @param string $type
     * @param array $metadata
     * @return array
     * @throws \Exception
     */
    public function transfer(
        int $fromUserId,
        int $fromWalletId,
        int $toUserId,
        int $toWalletId,
        float $amount,
        string $type,
        array $metadata = []
    ): array {
        try {
            DB::beginTransaction();

            // Debit from source wallet
            $debitTransaction = $this->debit($fromUserId, $fromWalletId, $amount, $type, array_merge($metadata, [
                'transfer_type' => 'outgoing',
                'to_user_id' => $toUserId,
                'to_wallet_id' => $toWalletId
            ]));

            // Credit to destination wallet
            $creditTransaction = $this->credit($toUserId, $toWalletId, $amount, $type, array_merge($metadata, [
                'transfer_type' => 'incoming',
                'from_user_id' => $fromUserId,
                'from_wallet_id' => $fromWalletId
            ]));

            DB::commit();
            return [
                'debit_transaction' => $debitTransaction,
                'credit_transaction' => $creditTransaction
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to transfer between wallets', [
                'from_user_id' => $fromUserId,
                'from_wallet_id' => $fromWalletId,
                'to_user_id' => $toUserId,
                'to_wallet_id' => $toWalletId,
                'amount' => $amount,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get wallet balance
     *
     * @param int $userId
     * @param int $walletId
     * @return float
     */
    public function getBalance(int $userId, int $walletId): float
    {
        $wallet = Wallet::where('user_id', $userId)
            ->where('id', $walletId)
            ->firstOrFail();

        return $wallet->balance;
    }

    /**
     * Get wallet transactions
     *
     * @param int $userId
     * @param int $walletId
     * @param array $filters
     * @return array
     */
    public function getTransactions(int $userId, int $walletId, array $filters = []): array
    {
        $query = WalletTransaction::where('user_id', $userId)
            ->where('wallet_id', $walletId);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('created_at', [$filters['start_date'], $filters['end_date']]);
        }

        $transactions = $query->latest()->paginate($filters['per_page'] ?? 10);

        return [
            'transactions' => $transactions->items(),
            'pagination' => [
                'total' => $transactions->total(),
                'per_page' => $transactions->perPage(),
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage()
            ]
        ];
    }

    /**
     * Validate credit operation based on wallet type rules
     */
    protected function validateCreditOperation(Wallet $wallet, float $amount): void
    {
        $rules = $wallet->walletType->rules;
        
        // Check if wallet is active
        if ($wallet->status !== 'active') {
            throw new \Exception('Wallet is not active');
        }

        // Check daily limit if set
        if (isset($rules['earn_rules']['daily_limit'])) {
            $dailyTotal = WalletTransaction::where('wallet_id', $wallet->id)
                ->where('type', 'credit')
                ->whereDate('created_at', Carbon::today())
                ->sum('amount');

            if (($dailyTotal + $amount) > $rules['earn_rules']['daily_limit']) {
                throw new \Exception('Daily credit limit exceeded');
            }
        }

        // Additional validation based on wallet type
        switch ($wallet->walletType->code) {
            case 'business_loyalty':
                // Validate business-specific rules
                break;
            case 'referral':
                // Validate referral-specific rules
                break;
            // Add more cases as needed
        }
    }

    /**
     * Validate debit operation based on wallet type rules
     */
    protected function validateDebitOperation(Wallet $wallet, float $amount): void
    {
        $rules = $wallet->walletType->rules;
        
        // Check if wallet is active
        if ($wallet->status !== 'active') {
            throw new \Exception('Wallet is not active');
        }

        // Check sufficient balance
        if ($wallet->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        // Check minimum redemption if set
        if (isset($rules['redeem_rules']['min_redemption']) && $amount < $rules['redeem_rules']['min_redemption']) {
            throw new \Exception('Amount below minimum redemption threshold');
        }

        // Check maximum redemption percentage if set
        if (isset($rules['redeem_rules']['max_redemption_percentage'])) {
            $maxAmount = ($wallet->balance * $rules['redeem_rules']['max_redemption_percentage']) / 100;
            if ($amount > $maxAmount) {
                throw new \Exception('Amount exceeds maximum redemption percentage');
            }
        }

        // Additional validation based on wallet type
        switch ($wallet->walletType->code) {
            case 'payout':
                // Validate payout-specific rules
                if (isset($rules['redeem_rules']['min_withdrawal']) && $amount < $rules['redeem_rules']['min_withdrawal']) {
                    throw new \Exception('Amount below minimum withdrawal threshold');
                }
                if (isset($rules['redeem_rules']['max_withdrawal']) && $amount > $rules['redeem_rules']['max_withdrawal']) {
                    throw new \Exception('Amount exceeds maximum withdrawal threshold');
                }
                break;
            // Add more cases as needed
        }
    }

    /**
     * Validate transfer operation based on wallet type rules
     */
    protected function validateTransferOperation(Wallet $fromWallet, Wallet $toWallet, float $amount): void
    {
        $fromRules = $fromWallet->walletType->rules;
        $toRules = $toWallet->walletType->rules;

        // Check if transfer is allowed
        if (!($fromRules['transfer_rules']['allow_transfer'] ?? false)) {
            throw new \Exception('Transfer not allowed for source wallet type');
        }

        // Validate debit operation on source wallet
        $this->validateDebitOperation($fromWallet, $amount);

        // Validate credit operation on destination wallet
        $this->validateCreditOperation($toWallet, $amount);

        // Additional validation based on wallet types
        switch ($fromWallet->walletType->code) {
            case 'business_loyalty':
                // Business loyalty points can only be transferred to universal wallet
                if ($toWallet->walletType->code !== 'universal') {
                    throw new \Exception('Business loyalty points can only be transferred to universal wallet');
                }
                break;
            // Add more cases as needed
        }
    }

    /**
     * Get transaction history for a wallet
     */
    public function getTransactionHistory(Wallet $wallet, array $filters = []): array
    {
        $query = WalletTransaction::where('wallet_id', $wallet->id);

        // Apply filters
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        $transactions = $query->latest()
            ->paginate($filters['per_page'] ?? 15);

        return [
            'transactions' => $transactions->items(),
            'pagination' => [
                'total' => $transactions->total(),
                'per_page' => $transactions->perPage(),
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage()
            ]
        ];
    }

    /**
     * Reverse a transaction
     */
    public function reverseTransaction(WalletTransaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction) {
            if ($transaction->reversed_at) {
                throw new \Exception('Transaction already reversed');
            }

            $wallet = $transaction->wallet;
            $amount = $transaction->amount;

            // Create reversal transaction
            $reversalTransaction = WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $transaction->type === 'credit' ? 'debit' : 'credit',
                'amount' => $amount,
                'balance_after' => $transaction->type === 'credit' 
                    ? $wallet->balance - $amount 
                    : $wallet->balance + $amount,
                'currency' => $wallet->currency,
                'status' => 'completed',
                'reference_type' => 'reversal',
                'reference_id' => $transaction->id,
                'description' => "Reversal of transaction #{$transaction->id}",
                'metadata' => ['original_transaction_id' => $transaction->id]
            ]);

            // Update original transaction
            $transaction->update([
                'reversed_at' => now(),
                'status' => 'reversed'
            ]);

            // Update wallet balance
            $wallet->update([
                'balance' => $transaction->type === 'credit' 
                    ? $wallet->balance - $amount 
                    : $wallet->balance + $amount,
                'last_activity_at' => now()
            ]);

            Log::info('Transaction reversed', [
                'transaction_id' => $transaction->id,
                'reversal_transaction_id' => $reversalTransaction->id,
                'wallet_id' => $wallet->id
            ]);

            return true;
        });
    }
} 