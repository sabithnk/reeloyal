<?php

namespace Database\Factories;

use App\Models\Contribution;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContributionFactory extends Factory
{
    protected $model = Contribution::class;

    public function definition()
    {
        return [
            'uuid' => $this->faker->uuid,
            'chapter_id' => Chapter::factory(),
            'member_id' => Member::factory(),
            'type' => $this->faker->randomElement(['membership', 'event', 'donation', 'sponsorship', 'other']),
            'amount' => $this->faker->randomFloat(2, 10, 1000),
            'payment_method' => $this->faker->randomElement(['cash', 'bank_transfer', 'credit_card', 'check', 'other']),
            'payment_reference' => $this->faker->bothify('REF-####-????'),
            'payment_date' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'status' => $this->faker->randomElement(['pending', 'completed', 'failed', 'refunded']),
            'notes' => $this->faker->optional()->sentence(),
            'created_by' => User::factory(),
            'updated_by' => function (array $attributes) {
                return $attributes['created_by'];
            }
        ];
    }

    /**
     * Set the contribution as pending.
     */
    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending'
            ];
        });
    }

    /**
     * Set the contribution as completed.
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed'
            ];
        });
    }

    /**
     * Set the contribution as failed.
     */
    public function failed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed'
            ];
        });
    }

    /**
     * Set the contribution as refunded.
     */
    public function refunded()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'refunded'
            ];
        });
    }

    /**
     * Set the contribution type as membership fee.
     */
    public function membership()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'membership'
            ];
        });
    }

    /**
     * Set the contribution type as event fee.
     */
    public function event()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'event'
            ];
        });
    }

    /**
     * Set the contribution type as donation.
     */
    public function donation()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'donation'
            ];
        });
    }

    /**
     * Set the contribution type as sponsorship.
     */
    public function sponsorship()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'sponsorship'
            ];
        });
    }

    /**
     * Set the payment method as cash.
     */
    public function cash()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'cash'
            ];
        });
    }

    /**
     * Set the payment method as bank transfer.
     */
    public function bankTransfer()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'bank_transfer'
            ];
        });
    }

    /**
     * Set the payment method as credit card.
     */
    public function creditCard()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'credit_card'
            ];
        });
    }

    /**
     * Set the payment method as check.
     */
    public function check()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'check'
            ];
        });
    }

    /**
     * Set a specific amount for the contribution.
     */
    public function amount(float $amount)
    {
        return $this->state(function (array $attributes) use ($amount) {
            return [
                'amount' => $amount
            ];
        });
    }

    /**
     * Set a specific payment date for the contribution.
     */
    public function paymentDate($date)
    {
        return $this->state(function (array $attributes) use ($date) {
            return [
                'payment_date' => $date
            ];
        });
    }

    /**
     * Set a specific payment reference for the contribution.
     */
    public function paymentReference($reference)
    {
        return $this->state(function (array $attributes) use ($reference) {
            return [
                'payment_reference' => $reference
            ];
        });
    }

    /**
     * Set notes for the contribution.
     */
    public function withNotes()
    {
        return $this->state(function (array $attributes) {
            return [
                'notes' => $this->faker->paragraph()
            ];
        });
    }
} 