<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    public function definition()
    {
        $type = $this->faker->randomElement(['credit', 'debit', 'transfer_in', 'transfer_out', 'adjustment']);
        $amount = $this->faker->randomFloat(2, 1, 1000);
        $status = $this->faker->randomElement(['pending', 'completed', 'failed', 'reversed']);

        return [
            'wallet_id' => Wallet::factory(),
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $amount,
            'currency' => 'USD',
            'status' => $status,
            'reference_type' => $this->faker->optional()->word,
            'reference_id' => $this->faker->optional()->numberBetween(1, 100),
            'related_wallet_id' => $this->faker->optional()->numberBetween(1, 100),
            'created_by' => User::factory(),
            'description' => $this->faker->sentence,
            'metadata' => $this->faker->optional()->array(),
            'reversed_at' => $status === 'reversed' ? $this->faker->dateTimeThisMonth() : null,
        ];
    }

    public function credit()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'credit',
                'status' => 'completed'
            ];
        });
    }

    public function debit()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'debit',
                'status' => 'completed'
            ];
        });
    }

    public function transfer()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => $this->faker->randomElement(['transfer_in', 'transfer_out']),
                'status' => 'completed'
            ];
        });
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending'
            ];
        });
    }

    public function failed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed'
            ];
        });
    }

    public function reversed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'reversed',
                'reversed_at' => $this->faker->dateTimeThisMonth()
            ];
        });
    }
} 