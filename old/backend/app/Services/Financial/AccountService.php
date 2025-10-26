<?php

namespace App\Services\Financial;

use App\Models\Financial\Account;
use App\Services\BaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountService extends BaseService
{
    /**
     * Create a new account
     *
     * @param array $data
     * @return Account
     */
    public function createAccount(array $data)
    {
        try {
            return DB::transaction(function () use ($data) {
                $account = new Account();
                $account->fill($data);
                $account->save();
                
                Log::info('Account created', ['account_id' => $account->id]);
                return $account;
            });
        } catch (\Exception $e) {
            Log::error('Failed to create account', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Update an existing account
     *
     * @param int $accountId
     * @param array $data
     * @return Account
     */
    public function updateAccount(int $accountId, array $data)
    {
        try {
            return DB::transaction(function () use ($accountId, $data) {
                $account = Account::findOrFail($accountId);
                $account->update($data);
                
                Log::info('Account updated', ['account_id' => $accountId]);
                return $account;
            });
        } catch (\Exception $e) {
            Log::error('Failed to update account', ['account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Get account by ID
     *
     * @param int $accountId
     * @return Account
     */
    public function getAccount(int $accountId)
    {
        return Account::findOrFail($accountId);
    }

    /**
     * Get all accounts for a user
     *
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserAccounts(int $userId)
    {
        return Account::where('user_id', $userId)->get();
    }

    /**
     * Delete an account
     *
     * @param int $accountId
     * @return bool
     */
    public function deleteAccount(int $accountId)
    {
        try {
            return DB::transaction(function () use ($accountId) {
                $account = Account::findOrFail($accountId);
                $account->delete();
                
                Log::info('Account deleted', ['account_id' => $accountId]);
                return true;
            });
        } catch (\Exception $e) {
            Log::error('Failed to delete account', ['account_id' => $accountId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Get account balance
     *
     * @param int $accountId
     * @return float
     */
    public function getAccountBalance(int $accountId)
    {
        $account = Account::findOrFail($accountId);
        return $account->balance;
    }

    /**
     * Update account balance
     *
     * @param int $accountId
     * @param float $amount
     * @param string $type (credit/debit)
     * @return Account
     */
    public function updateBalance(int $accountId, float $amount, string $type)
    {
        try {
            return DB::transaction(function () use ($accountId, $amount, $type) {
                $account = Account::findOrFail($accountId);
                
                if ($type === 'credit') {
                    $account->balance += $amount;
                } else {
                    $account->balance -= $amount;
                }
                
                $account->save();
                
                Log::info('Account balance updated', [
                    'account_id' => $accountId,
                    'amount' => $amount,
                    'type' => $type
                ]);
                
                return $account;
            });
        } catch (\Exception $e) {
            Log::error('Failed to update account balance', [
                'account_id' => $accountId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 