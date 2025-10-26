<?php

namespace Tests\Feature\Wallet;

use App\Models\User;
use App\Models\Business;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;
    protected $wallet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
        $this->wallet = Wallet::factory()->create([
            'user_id' => $this->user->id,
        ]);
    }

    public function test_user_can_view_wallet_details()
    {
        $response = $this->actingAsUser()->getJson('/api/wallets/' . $this->wallet->id);
        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                'id', 'user_id', 'business_id', 'balance', 'currency', 'status', 'settings', 'created_at', 'updated_at'
            ]
        ]);
    }

    public function test_user_can_get_wallet_balance()
    {
        $response = $this->actingAsUser()->getJson('/api/wallets/' . $this->wallet->id . '/balance');
        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'balance',
            'currency',
        ]);
    }

    public function test_user_can_credit_wallet()
    {
        $data = [
            'amount' => 100.00,
            'description' => 'Test credit',
        ];
        $response = $this->actingAsUser()->postJson('/api/wallets/' . $this->wallet->id . '/credit', $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('wallets', [
            'id' => $this->wallet->id,
            'balance' => 100.00,
        ]);
    }

    public function test_user_can_debit_wallet()
    {
        $this->wallet->update(['balance' => 200.00]);
        $data = [
            'amount' => 50.00,
            'description' => 'Test debit',
        ];
        $response = $this->actingAsUser()->postJson('/api/wallets/' . $this->wallet->id . '/debit', $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('wallets', [
            'id' => $this->wallet->id,
            'balance' => 150.00,
        ]);
    }

    public function test_user_cannot_debit_wallet_insufficient_funds()
    {
        $this->wallet->update(['balance' => 10.00]);
        $data = [
            'amount' => 50.00,
            'description' => 'Overdraft attempt',
        ];
        $response = $this->actingAsUser()->postJson('/api/wallets/' . $this->wallet->id . '/debit', $data);
        $response->assertStatus(400);
    }

    public function test_user_can_transfer_between_wallets()
    {
        $this->wallet->update(['balance' => 200.00]);
        $recipient = $this->createUser();
        $recipientWallet = $this->createWallet(['user_id' => $recipient->id, 'balance' => 0]);
        $data = [
            'recipient_wallet_id' => $recipientWallet->id,
            'amount' => 50.00,
            'description' => 'Test transfer',
        ];
        $response = $this->actingAsUser()->postJson('/api/wallets/' . $this->wallet->id . '/transfer', $data);
        $this->assertOk($response);
        $this->assertDatabaseHas('wallets', [
            'id' => $this->wallet->id,
            'balance' => 150.00,
        ]);
        $this->assertDatabaseHas('wallets', [
            'id' => $recipientWallet->id,
            'balance' => 50.00,
        ]);
    }

    public function test_user_can_get_wallet_transactions()
    {
        Transaction::factory()->count(3)->create([
            'wallet_id' => $this->wallet->id,
        ]);
        $response = $this->actingAsUser()->getJson('/api/wallets/' . $this->wallet->id . '/transactions');
        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                '*' => [
                    'id', 'wallet_id', 'type', 'amount', 'description', 'status', 'metadata', 'created_at', 'updated_at'
                ]
            ]
        ]);
    }

    public function test_user_cannot_access_other_users_wallet()
    {
        $otherUser = $this->createUser();
        $otherWallet = $this->createWallet(['user_id' => $otherUser->id]);
        $response = $this->actingAsUser()->getJson('/api/wallets/' . $otherWallet->id);
        $this->assertForbidden($response);
    }
} 