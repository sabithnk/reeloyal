<?php

namespace Database\Factories;

use App\Models\Wallet;
use App\Models\User;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'business_id' => null,
            'balance' => $this->faker->randomFloat(2, 0, 10000),
            'currency' => $this->faker->randomElement(['USD', 'EUR', 'GBP']),
            'status' => $this->faker->randomElement(['active', 'inactive', 'frozen']),
            'settings' => [
                'transaction_limits' => [
                    'daily' => 1000,
                    'monthly' => 10000,
                ],
                'notification_preferences' => [
                    'email' => true,
                    'sms' => false,
                ],
            ],
        ];
    }

    public function forUser(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'user_id' => $user->id,
                'business_id' => null,
            ];
        });
    }

    public function forBusiness(Business $business)
    {
        return $this->state(function (array $attributes) use ($business) {
            return [
                'user_id' => null,
                'business_id' => $business->id,
            ];
        });
    }

    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'active',
            ];
        });
    }

    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'inactive',
            ];
        });
    }

    public function frozen()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'frozen',
            ];
        });
    }
} 