<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Business;
use App\Models\Wallet;
use App\Models\Chapter;
use App\Models\ChapterMember;
use App\Models\ReferralTree;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call([
            // Core seeders
            ChapterSeeder::class,
            UserSeeder::class,
            
            // Member and Contribution seeders
            MemberSeeder::class,
            ContributionTypeSeeder::class,
            ContributionSeeder::class,
            
            // Additional seeders
            CommitteeSeeder::class,
            EventSeeder::class,
            WalletSeeder::class,
        ]);

        // Create admin user
        $admin = User::create([
            'uuid' => Str::uuid(),
            'email' => 'admin@reeloyal.com',
            'password' => Hash::make('password'),
            'first_name' => 'Admin',
            'last_name' => 'User',
            'role' => 'admin',
            'status' => 'active',
        ]);

        // Create business owner
        $businessOwner = User::create([
            'uuid' => Str::uuid(),
            'email' => 'owner@reeloyal.com',
            'password' => Hash::make('password'),
            'first_name' => 'Business',
            'last_name' => 'Owner',
            'role' => 'business_owner',
            'status' => 'active',
        ]);

        // Create customer
        $customer = User::create([
            'uuid' => Str::uuid(),
            'email' => 'customer@reeloyal.com',
            'password' => Hash::make('password'),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'role' => 'customer',
            'status' => 'active',
        ]);

        // Create brand HQ
        $brandHq = Business::create([
            'uuid' => Str::uuid(),
            'name' => 'Reeloyal Brand HQ',
            'type' => 'brand_hq',
            'owner_id' => $businessOwner->id,
            'status' => 'active',
        ]);

        // Create distributor
        $distributor = Business::create([
            'uuid' => Str::uuid(),
            'name' => 'Reeloyal Distributor',
            'type' => 'distributor',
            'parent_id' => $brandHq->id,
            'owner_id' => $businessOwner->id,
            'status' => 'active',
        ]);

        // Create retailer
        $retailer = Business::create([
            'uuid' => Str::uuid(),
            'name' => 'Reeloyal Retail Store',
            'type' => 'retailer',
            'parent_id' => $distributor->id,
            'owner_id' => $businessOwner->id,
            'status' => 'active',
        ]);

        // Create wallets
        $adminWallet = Wallet::create([
            'uuid' => Str::uuid(),
            'user_id' => $admin->id,
            'type' => 'universal',
            'balance' => 1000.00,
            'status' => 'active',
        ]);

        $businessWallet = Wallet::create([
            'uuid' => Str::uuid(),
            'business_id' => $brandHq->id,
            'type' => 'business',
            'balance' => 5000.00,
            'status' => 'active',
        ]);

        $customerWallet = Wallet::create([
            'uuid' => Str::uuid(),
            'user_id' => $customer->id,
            'type' => 'universal',
            'balance' => 100.00,
            'status' => 'active',
        ]);

        // Create chapter
        $chapter = Chapter::create([
            'uuid' => Str::uuid(),
            'name' => 'Main Chapter',
            'description' => 'Main business networking chapter',
            'location' => 'New York',
            'status' => 'active',
        ]);

        // Add members to chapter
        ChapterMember::create([
            'chapter_id' => $chapter->id,
            'user_id' => $admin->id,
            'role' => 'admin',
            'status' => 'active',
        ]);

        ChapterMember::create([
            'chapter_id' => $chapter->id,
            'user_id' => $businessOwner->id,
            'role' => 'leader',
            'status' => 'active',
        ]);

        ChapterMember::create([
            'chapter_id' => $chapter->id,
            'user_id' => $customer->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        // Create referral tree
        ReferralTree::create([
            'user_id' => $customer->id,
            'referrer_id' => $businessOwner->id,
            'level' => 1,
            'path' => $businessOwner->id,
        ]);
    }
}
