<?php

namespace Database\Factories;

use App\Models\ChapterMember;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChapterMemberFactory extends Factory
{
    protected $model = ChapterMember::class;

    public function definition()
    {
        return [
            'chapter_id' => Chapter::factory(),
            'user_id' => User::factory(),
            'role' => $this->faker->randomElement(['member', 'leader', 'admin']),
            'status' => $this->faker->randomElement(['active', 'inactive']),
            'joined_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'settings' => [
                'notification_preferences' => [
                    'email' => true,
                    'sms' => false,
                ],
                'privacy_settings' => [
                    'profile_visibility' => 'public',
                    'show_attendance' => true,
                ],
            ],
        ];
    }

    public function member()
    {
        return $this->state(function (array $attributes) {
            return [
                'role' => 'member',
            ];
        });
    }

    public function leader()
    {
        return $this->state(function (array $attributes) {
            return [
                'role' => 'leader',
            ];
        });
    }

    public function admin()
    {
        return $this->state(function (array $attributes) {
            return [
                'role' => 'admin',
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

    public function forChapter(Chapter $chapter)
    {
        return $this->state(function (array $attributes) use ($chapter) {
            return [
                'chapter_id' => $chapter->id,
            ];
        });
    }

    public function forUser(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'user_id' => $user->id,
            ];
        });
    }
} 