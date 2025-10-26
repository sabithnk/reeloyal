<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletType;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    public function run()
    {
        // Create wallet types
        $walletTypes = [
            [
                'name' => 'Business Loyalty Wallet',
                'code' => 'BLW',
                'description' => 'Points earned at specific businesses',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => false,
                    'daily_limit' => 1000,
                    'min_transfer' => 0,
                    'max_transfer' => 0,
                    'expiry_days' => 365,
                    'redemption_rules' => [
                        'min_points' => 100,
                        'max_points_per_transaction' => 1000,
                        'points_to_currency_ratio' => 0.01
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Universal Wallet',
                'code' => 'UNW',
                'description' => 'Points earned from purchases outside specific categories',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => true,
                    'daily_limit' => 2000,
                    'min_transfer' => 100,
                    'max_transfer' => 1000,
                    'expiry_days' => 730,
                    'redemption_rules' => [
                        'min_points' => 50,
                        'max_points_per_transaction' => 2000,
                        'points_to_currency_ratio' => 0.02
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Referral Wallet',
                'code' => 'REFW',
                'description' => 'Points from referral activities',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => true,
                    'daily_limit' => 5000,
                    'min_transfer' => 200,
                    'max_transfer' => 2000,
                    'expiry_days' => 365,
                    'redemption_rules' => [
                        'min_points' => 200,
                        'max_points_per_transaction' => 5000,
                        'points_to_currency_ratio' => 0.03
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Club Wallet',
                'code' => 'CLBW',
                'description' => 'Points from club activities',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => true,
                    'daily_limit' => 3000,
                    'min_transfer' => 150,
                    'max_transfer' => 1500,
                    'expiry_days' => 180,
                    'redemption_rules' => [
                        'min_points' => 150,
                        'max_points_per_transaction' => 3000,
                        'points_to_currency_ratio' => 0.02
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Business Wallet',
                'code' => 'BUSW',
                'description' => 'For business earnings and payouts',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => true,
                    'daily_limit' => 10000,
                    'min_transfer' => 500,
                    'max_transfer' => 5000,
                    'expiry_days' => null,
                    'redemption_rules' => [
                        'min_points' => 500,
                        'max_points_per_transaction' => 10000,
                        'points_to_currency_ratio' => 1.00
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Payout Wallet',
                'code' => 'PAYW',
                'description' => 'For funds eligible for withdrawal',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => false,
                    'daily_limit' => 50000,
                    'min_transfer' => 0,
                    'max_transfer' => 0,
                    'expiry_days' => null,
                    'redemption_rules' => [
                        'min_points' => 1000,
                        'max_points_per_transaction' => 50000,
                        'points_to_currency_ratio' => 1.00,
                        'withdrawal_rules' => [
                            'min_withdrawal' => 1000,
                            'max_withdrawal' => 50000,
                            'processing_fee' => 0.02,
                            'processing_time' => '2-3 business days'
                        ]
                    ]
                ],
                'is_active' => true
            ],
            [
                'name' => 'Company Wallet',
                'code' => 'COMPW',
                'description' => 'For non-referred businesses',
                'rules' => [
                    'can_earn' => true,
                    'can_redeem' => true,
                    'can_transfer' => false,
                    'daily_limit' => 100000,
                    'min_transfer' => 0,
                    'max_transfer' => 0,
                    'expiry_days' => null,
                    'redemption_rules' => [
                        'min_points' => 1000,
                        'max_points_per_transaction' => 100000,
                        'points_to_currency_ratio' => 1.00,
                        'admin_only' => true
                    ]
                ],
                'is_active' => true
            ]
        ];

        foreach ($walletTypes as $type) {
            WalletType::create($type);
        }

        // Create test wallets for a sample user
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);

        foreach (WalletType::all() as $type) {
            Wallet::create([
                'user_id' => $user->id,
                'wallet_type_id' => $type->id,
                'balance' => 0,
                'currency' => 'USD',
                'is_active' => true
            ]);
        }
    }
} 