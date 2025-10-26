<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_admin_user()
    {
        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@reeloyal.com',
            'role' => 'admin',
        ]);
    }

    public function test_seeder_does_not_duplicate_admin_user()
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $adminCount = User::where('email', 'admin@reeloyal.com')->count();
        $this->assertEquals(1, $adminCount);
    }
} 