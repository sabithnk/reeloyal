<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MemberFactory extends Factory
{
    protected $model = Member::class;

    public function definition()
    {
        return [
            'uuid' => $this->faker->uuid,
            'chapter_id' => Chapter::factory(),
            'user_id' => User::factory(),
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'email' => $this->faker->unique()->safeEmail,
            'phone' => $this->faker->phoneNumber,
            'address' => $this->faker->streetAddress,
            'city' => $this->faker->city,
            'state' => $this->faker->state,
            'country' => $this->faker->country,
            'postal_code' => $this->faker->postcode,
            'date_of_birth' => $this->faker->dateTimeBetween('-60 years', '-18 years'),
            'gender' => $this->faker->randomElement(['male', 'female', 'other']),
            'occupation' => $this->faker->jobTitle,
            'company' => $this->faker->company,
            'position' => $this->faker->jobTitle,
            'bio' => $this->faker->paragraph,
            'profile_photo' => null,
            'membership_status' => $this->faker->randomElement(['active', 'inactive', 'pending']),
            'membership_type' => $this->faker->randomElement(['regular', 'premium', 'lifetime']),
            'membership_start_date' => $this->faker->dateTimeBetween('-5 years', 'now'),
            'membership_end_date' => $this->faker->dateTimeBetween('now', '+5 years'),
            'created_by' => User::factory(),
            'updated_by' => function (array $attributes) {
                return $attributes['created_by'];
            }
        ];
    }

    /**
     * Set the member as active.
     */
    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_status' => 'active',
                'membership_start_date' => now()->subYear(),
                'membership_end_date' => now()->addYear()
            ];
        });
    }

    /**
     * Set the member as inactive.
     */
    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_status' => 'inactive',
                'membership_start_date' => now()->subYear(),
                'membership_end_date' => now()->subMonth()
            ];
        });
    }

    /**
     * Set the member as pending.
     */
    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_status' => 'pending',
                'membership_start_date' => null,
                'membership_end_date' => null
            ];
        });
    }

    /**
     * Set the member type as regular.
     */
    public function regular()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_type' => 'regular'
            ];
        });
    }

    /**
     * Set the member type as premium.
     */
    public function premium()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_type' => 'premium'
            ];
        });
    }

    /**
     * Set the member type as lifetime.
     */
    public function lifetime()
    {
        return $this->state(function (array $attributes) {
            return [
                'membership_type' => 'lifetime',
                'membership_end_date' => null
            ];
        });
    }

    /**
     * Set a specific gender for the member.
     */
    public function gender(string $gender)
    {
        return $this->state(function (array $attributes) use ($gender) {
            return [
                'gender' => $gender
            ];
        });
    }

    /**
     * Set a specific age for the member.
     */
    public function age(int $age)
    {
        return $this->state(function (array $attributes) use ($age) {
            return [
                'date_of_birth' => now()->subYears($age)
            ];
        });
    }

    /**
     * Set a specific location for the member.
     */
    public function location(string $city, string $state, string $country)
    {
        return $this->state(function (array $attributes) use ($city, $state, $country) {
            return [
                'city' => $city,
                'state' => $state,
                'country' => $country
            ];
        });
    }

    /**
     * Set a specific occupation and company for the member.
     */
    public function occupation(string $occupation, string $company, string $position)
    {
        return $this->state(function (array $attributes) use ($occupation, $company, $position) {
            return [
                'occupation' => $occupation,
                'company' => $company,
                'position' => $position
            ];
        });
    }

    /**
     * Set a profile photo for the member.
     */
    public function withProfilePhoto()
    {
        return $this->state(function (array $attributes) {
            return [
                'profile_photo' => 'profile-photos/' . Str::random(40) . '.jpg'
            ];
        });
    }

    /**
     * Set a bio for the member.
     */
    public function withBio()
    {
        return $this->state(function (array $attributes) {
            return [
                'bio' => $this->faker->paragraphs(3, true)
            ];
        });
    }

    /**
     * Set a specific chapter for the member.
     */
    public function forChapter(Chapter $chapter)
    {
        return $this->state(function (array $attributes) use ($chapter) {
            return [
                'chapter_id' => $chapter->id
            ];
        });
    }

    /**
     * Set a specific user for the member.
     */
    public function forUser(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'user_id' => $user->id
            ];
        });
    }
} 