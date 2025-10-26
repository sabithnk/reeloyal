<?php

namespace Tests\Unit\Traits;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasAdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_not_admin_by_default()
    {
        $user = User::factory()->create();
        
        $this->assertFalse($user->isAdmin());
    }

    public function test_can_make_user_admin()
    {
        $user = User::factory()->create();
        
        $user->makeAdmin();
        
        $this->assertTrue($user->isAdmin());
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_can_remove_admin_role()
    {
        $user = User::factory()->create(['role' => 'admin']);
        
        $user->removeAdmin();
        
        $this->assertFalse($user->isAdmin());
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'user',
        ]);
    }
} 