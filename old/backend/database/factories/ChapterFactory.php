<?php

namespace Database\Factories;

use App\Models\Chapter;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChapterFactory extends Factory
{
    protected $model = Chapter::class;

    public function definition()
    {
        return [
            'name' => $this->faker->company() . ' Chapter',
            'description' => $this->faker->paragraph(),
            'location' => $this->faker->address(),
            'meeting_schedule' => $this->faker->randomElement([
                'Every Monday at 6 PM',
                'Every Tuesday at 7 PM',
                'Every Wednesday at 6:30 PM',
                'Every Thursday at 7:30 PM',
                'Every Friday at 6 PM',
            ]),
            'status' => $this->faker->randomElement(['active', 'inactive']),
            'settings' => [
                'meeting_preferences' => [
                    'location_type' => $this->faker->randomElement(['physical', 'virtual', 'hybrid']),
                    'max_members' => $this->faker->numberBetween(10, 50),
                ],
                'notification_preferences' => [
                    'email' => true,
                    'sms' => false,
                ],
                'privacy_settings' => [
                    'member_visibility' => 'public',
                    'meeting_visibility' => 'members_only',
                ],
            ],
        ];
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

    public function physical()
    {
        return $this->state(function (array $attributes) {
            return [
                'settings' => array_merge($attributes['settings'], [
                    'meeting_preferences' => [
                        'location_type' => 'physical',
                        'max_members' => $attributes['settings']['meeting_preferences']['max_members'],
                    ],
                ]),
            ];
        });
    }

    public function virtual()
    {
        return $this->state(function (array $attributes) {
            return [
                'settings' => array_merge($attributes['settings'], [
                    'meeting_preferences' => [
                        'location_type' => 'virtual',
                        'max_members' => $attributes['settings']['meeting_preferences']['max_members'],
                    ],
                ]),
            ];
        });
    }

    public function hybrid()
    {
        return $this->state(function (array $attributes) {
            return [
                'settings' => array_merge($attributes['settings'], [
                    'meeting_preferences' => [
                        'location_type' => 'hybrid',
                        'max_members' => $attributes['settings']['meeting_preferences']['max_members'],
                    ],
                ]),
            ];
        });
    }
} 