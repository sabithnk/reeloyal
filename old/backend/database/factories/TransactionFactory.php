<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition()
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => $this->faker->randomElement(['credit', 'debit', 'transfer']),
            'amount' => $this->faker->randomFloat(2, 1, 1000),
            'description' => $this->faker->sentence(),
            'status' => $this->faker->randomElement(['pending', 'completed', 'failed', 'cancelled']),
            'metadata' => [
                'ip_address' => $this->faker->ipv4(),
                'user_agent' => $this->faker->userAgent(),
                'location' => [
                    'country' => $this->faker->country(),
                    'city' => $this->faker->city(),
                ],
            ],
        ];
    }

    public function credit()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'credit',
            ];
        });
    }

    public function debit()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'debit',
            ];
        });
    }

    public function transfer()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'transfer',
            ];
        });
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
            ];
        });
    }

    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed',
            ];
        });
    }

    public function failed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed',
            ];
        });
    }

    public function cancelled()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'cancelled',
            ];
        });
    }
} 