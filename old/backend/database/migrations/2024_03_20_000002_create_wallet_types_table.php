<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::create('wallet_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('description')->nullable();
            $table->json('rules')->nullable(); // JSON for earning/redeem/transfer rules
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert default wallet types
        DB::table('wallet_types')->insert([
            [
                'name' => 'Business Loyalty Wallet',
                'code' => 'business_loyalty',
                'description' => 'Points earned at specific businesses in Supermarket, Restaurants, and F&B categories',
                'rules' => json_encode([
                    'earn_rules' => [
                        'purchase_based' => true,
                        'referral_based' => true,
                        'business_specific' => true
                    ],
                    'redeem_rules' => [
                        'business_specific' => true,
                        'min_redemption' => 0,
                        'max_redemption_percentage' => 100
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => false
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Universal Wallet',
                'code' => 'universal',
                'description' => 'Points earned from purchases at businesses outside specific categories',
                'rules' => json_encode([
                    'earn_rules' => [
                        'purchase_based' => true,
                        'referral_based' => false,
                        'business_specific' => false
                    ],
                    'redeem_rules' => [
                        'business_specific' => false,
                        'min_redemption' => 0,
                        'max_redemption_percentage' => 100
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => true
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Referral Wallet',
                'code' => 'referral',
                'description' => 'Points earned from referral activities and MLM commissions',
                'rules' => json_encode([
                    'earn_rules' => [
                        'purchase_based' => false,
                        'referral_based' => true,
                        'mlm_commission' => true
                    ],
                    'redeem_rules' => [
                        'business_specific' => false,
                        'min_redemption' => 0,
                        'max_redemption_percentage' => 100
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => true
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Club Wallet',
                'code' => 'club',
                'description' => 'Points earned from club activities and networking',
                'rules' => json_encode([
                    'earn_rules' => [
                        'activity_based' => true,
                        'networking_based' => true
                    ],
                    'redeem_rules' => [
                        'business_specific' => false,
                        'min_redemption' => 0,
                        'max_redemption_percentage' => 100
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => true
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Business Wallet',
                'code' => 'business',
                'description' => 'Wallet for business earnings and payouts',
                'rules' => json_encode([
                    'earn_rules' => [
                        'transaction_based' => true,
                        'commission_based' => true
                    ],
                    'redeem_rules' => [
                        'business_specific' => true,
                        'min_redemption' => 0,
                        'max_redemption_percentage' => 100
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => true
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Payout Wallet',
                'code' => 'payout',
                'description' => 'Wallet for funds eligible for withdrawal',
                'rules' => json_encode([
                    'earn_rules' => [
                        'transfer_based' => true
                    ],
                    'redeem_rules' => [
                        'withdrawal_only' => true,
                        'min_withdrawal' => 10,
                        'max_withdrawal' => 10000
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => false
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Company Wallet',
                'code' => 'company',
                'description' => 'Wallet for non-referred businesses and platform earnings',
                'rules' => json_encode([
                    'earn_rules' => [
                        'platform_commission' => true,
                        'non_referred_business' => true
                    ],
                    'redeem_rules' => [
                        'admin_only' => true
                    ],
                    'transfer_rules' => [
                        'allow_transfer' => false
                    ]
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('wallet_types');
    }
}; 