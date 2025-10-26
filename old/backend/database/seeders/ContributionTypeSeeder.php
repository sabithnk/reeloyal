<?php

namespace Database\Seeders;

use App\Models\ContributionType;
use Illuminate\Database\Seeder;

class ContributionTypeSeeder extends Seeder
{
    public function run()
    {
        $types = [
            [
                'name' => 'Membership Fee',
                'code' => 'membership',
                'description' => 'Annual membership fee for chapter members',
                'min_amount' => 100.00,
                'max_amount' => 1000.00,
                'settings' => [
                    'recurring' => true,
                    'frequency' => 'yearly',
                    'grace_period' => 30 // days
                ]
            ],
            [
                'name' => 'Event Fee',
                'code' => 'event',
                'description' => 'Fee for chapter events and meetings',
                'min_amount' => 10.00,
                'max_amount' => 500.00,
                'settings' => [
                    'recurring' => false,
                    'requires_registration' => true
                ]
            ],
            [
                'name' => 'Donation',
                'code' => 'donation',
                'description' => 'Voluntary donations to the chapter',
                'min_amount' => 5.00,
                'max_amount' => null,
                'settings' => [
                    'recurring' => false,
                    'tax_deductible' => true
                ]
            ],
            [
                'name' => 'Sponsorship',
                'code' => 'sponsorship',
                'description' => 'Sponsorship contributions for chapter activities',
                'min_amount' => 50.00,
                'max_amount' => 5000.00,
                'settings' => [
                    'recurring' => false,
                    'requires_approval' => true,
                    'benefits' => [
                        'logo_display',
                        'event_mention',
                        'social_media_promotion'
                    ]
                ]
            ]
        ];

        foreach ($types as $type) {
            ContributionType::create($type);
        }
    }
} 