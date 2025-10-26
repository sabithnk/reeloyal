<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_non_admin_user_cannot_access_admin_routes()
    {
        $user = User::factory()->create(['role' => 'user']);
        
        $response = $this->actingAs($user)
            ->postJson('/api/gamification/lucky-draws/1/draw');
        
        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'Unauthorized. Admin access required.'
        ]);
    }

    public function test_admin_user_can_access_admin_routes()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        
        $response = $this->actingAs($admin)
            ->postJson('/api/gamification/lucky-draws/1/draw');
        
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_access_admin_routes()
    {
        $response = $this->postJson('/api/gamification/lucky-draws/1/draw');
        
        $response->assertStatus(401);
    }
} 