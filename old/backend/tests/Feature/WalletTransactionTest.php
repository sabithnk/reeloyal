<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WalletType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $wallet;
    protected $walletType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->walletType = WalletType::create([
            'name' => 'Test Wallet Type',
            'code' => 'TEST',
            'description' => 'Test wallet type for testing',
            'rules' => [
                'can_earn' => true,
                'can_redeem' => true,
                'can_transfer' => true,
                'daily_limit' => 1000,
                'min_transfer' => 1,
                'max_transfer' => 100
            ],
            'is_active' => true
        ]);

        $this->wallet = Wallet::create([
            'user_id' => $this->user->id,
            'wallet_type_id' => $this->walletType->id,
            'balance' => 0,
            'currency' => 'USD',
            'is_active' => true
        ]);
    }

    public function test_can_list_wallet_transactions()
    {
        // Create some test transactions
        WalletTransaction::factory()->count(3)->create([
            'wallet_id' => $this->wallet->id,
            'type' => 'credit',
            'amount' => 100,
            'status' => 'completed'
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/wallets/{$this->wallet->id}/transactions");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'transactions' => [
                    'data' => [
                        '*' => [
                            'id',
                            'type',
                            'amount',
                            'balance_after',
                            'status',
                            'created_at'
                        ]
                    ]
                ],
                'summary' => [
                    'total_credits',
                    'total_debits',
                    'current_balance'
                ]
            ]);
    }

    public function test_can_credit_wallet()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/wallets/{$this->wallet->id}/transactions/credit", [
                'amount' => 100,
                'description' => 'Test credit',
                'reference_type' => 'test',
                'reference_id' => 1
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'transaction' => [
                    'id',
                    'type',
                    'amount',
                    'balance_after',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $this->wallet->id,
            'type' => 'credit',
            'amount' => 100,
            'status' => 'completed'
        ]);

        $this->assertEquals(100, $this->wallet->fresh()->balance);
    }

    public function test_can_debit_wallet()
    {
        // First credit the wallet
        $this->wallet->update(['balance' => 100]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/wallets/{$this->wallet->id}/transactions/debit", [
                'amount' => 50,
                'description' => 'Test debit',
                'reference_type' => 'test',
                'reference_id' => 1
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'transaction' => [
                    'id',
                    'type',
                    'amount',
                    'balance_after',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $this->wallet->id,
            'type' => 'debit',
            'amount' => 50,
            'status' => 'completed'
        ]);

        $this->assertEquals(50, $this->wallet->fresh()->balance);
    }

    public function test_can_transfer_between_wallets()
    {
        // Create a destination wallet
        $destinationWallet = Wallet::create([
            'user_id' => $this->user->id,
            'wallet_type_id' => $this->walletType->id,
            'balance' => 0,
            'currency' => 'USD',
            'is_active' => true
        ]);

        // Credit the source wallet
        $this->wallet->update(['balance' => 100]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/wallets/{$this->wallet->id}/transactions/transfer", [
                'amount' => 50,
                'destination_wallet_id' => $destinationWallet->id,
                'description' => 'Test transfer'
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'source_transaction' => [
                    'id',
                    'type',
                    'amount',
                    'status'
                ],
                'destination_transaction' => [
                    'id',
                    'type',
                    'amount',
                    'status'
                ]
            ]);

        $this->assertEquals(50, $this->wallet->fresh()->balance);
        $this->assertEquals(50, $destinationWallet->fresh()->balance);
    }

    public function test_can_reverse_transaction()
    {
        // Create a completed transaction
        $transaction = WalletTransaction::create([
            'wallet_id' => $this->wallet->id,
            'type' => 'credit',
            'amount' => 100,
            'balance_after' => 100,
            'status' => 'completed',
            'description' => 'Test transaction'
        ]);

        $this->wallet->update(['balance' => 100]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/wallet-transactions/{$transaction->id}/reverse");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'reversal_transaction' => [
                    'id',
                    'type',
                    'amount',
                    'status'
                ]
            ]);

        $this->assertEquals(0, $this->wallet->fresh()->balance);
        $this->assertEquals('reversed', $transaction->fresh()->status);
    }

    public function test_cannot_debit_more_than_balance()
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/wallets/{$this->wallet->id}/transactions/debit", [
                'amount' => 100,
                'description' => 'Test debit',
                'reference_type' => 'test',
                'reference_id' => 1
            ]);

        $response->assertStatus(500)
            ->assertJsonStructure([
                'message',
                'error'
            ]);
    }

    public function test_cannot_transfer_more_than_balance()
    {
        // Create a destination wallet
        $destinationWallet = Wallet::create([
            'user_id' => $this->user->id,
            'wallet_type_id' => $this->walletType->id,
            'balance' => 0,
            'currency' => 'USD',
            'is_active' => true
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/wallets/{$this->wallet->id}/transactions/transfer", [
                'amount' => 100,
                'destination_wallet_id' => $destinationWallet->id,
                'description' => 'Test transfer'
            ]);

        $response->assertStatus(500)
            ->assertJsonStructure([
                'message',
                'error'
            ]);
    }

    public function test_cannot_reverse_already_reversed_transaction()
    {
        // Create a reversed transaction
        $transaction = WalletTransaction::create([
            'wallet_id' => $this->wallet->id,
            'type' => 'credit',
            'amount' => 100,
            'balance_after' => 100,
            'status' => 'reversed',
            'description' => 'Test transaction',
            'reversed_at' => now()
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/wallet-transactions/{$transaction->id}/reverse");

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Transaction cannot be reversed'
            ]);
    }
} 