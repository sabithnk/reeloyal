<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;

class GamificationSeeder extends Seeder
{
    public function run()
    {
        // Create initial tasks
        $tasks = [
            [
                'name' => 'Complete Profile',
                'description' => 'Complete your profile with all required information',
                'points' => 100,
                'type' => 'profile',
                'target_value' => 1,
                'start_date' => now(),
                'end_date' => now()->addYear(),
                'is_active' => true
            ],
            [
                'name' => 'First Purchase',
                'description' => 'Make your first purchase on the platform',
                'points' => 200,
                'type' => 'purchase',
                'target_value' => 1,
                'start_date' => now(),
                'end_date' => now()->addYear(),
                'is_active' => true
            ],
            [
                'name' => 'Refer a Friend',
                'description' => 'Refer a friend to join the platform',
                'points' => 300,
                'type' => 'referral',
                'target_value' => 1,
                'start_date' => now(),
                'end_date' => now()->addYear(),
                'is_active' => true
            ]
        ];

        foreach ($tasks as $task) {
            Task::create($task);
        }

        // Create initial badges
        $badges = [
            [
                'name' => 'Profile Master',
                'description' => 'Complete your profile with all information',
                'image_path' => 'badges/profile-master.png',
                'criteria_type' => 'tasks',
                'threshold' => 1,
                'is_active' => true
            ],
            [
                'name' => 'Shopping Enthusiast',
                'description' => 'Make 5 purchases on the platform',
                'image_path' => 'badges/shopping-enthusiast.png',
                'criteria_type' => 'tasks',
                'threshold' => 5,
                'is_active' => true
            ],
            [
                'name' => 'Referral Champion',
                'description' => 'Refer 3 friends to join the platform',
                'image_path' => 'badges/referral-champion.png',
                'criteria_type' => 'referrals',
                'threshold' => 3,
                'is_active' => true
            ]
        ];

        foreach ($badges as $badge) {
            Badge::create($badge);
        }

        // Create initial lucky draw
        LuckyDraw::create([
            'name' => 'Welcome Lucky Draw',
            'description' => 'Win exciting prizes in our welcome lucky draw',
            'prize' => 'Shopping Voucher worth $100',
            'ticket_price' => 100,
            'max_tickets' => 1000,
            'start_date' => now(),
            'end_date' => now()->addMonth(),
            'is_active' => true
        ]);
    }
} 