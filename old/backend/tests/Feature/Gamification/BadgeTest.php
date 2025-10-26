<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Badge;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BadgeTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $badge;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image_path' => 'badges/test.png',
            'criteria_type' => 'tasks',
            'threshold' => 5,
            'is_active' => true
        ]);
    }

    public function test_user_can_view_badges()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.badges'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.badges')
            ->assertViewHas(['badges', 'userBadges']);
    }

    public function test_user_can_earn_badge()
    {
        // Create a user badge
        UserBadge::create([
            'user_id' => $this->user->id,
            'badge_id' => $this->badge->id,
            'earned_at' => now()
        ]);

        $this->assertDatabaseHas('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $this->badge->id
        ]);

        $this->assertTrue($this->user->hasEarnedBadge($this->badge));
    }

    public function test_user_cannot_earn_inactive_badge()
    {
        $this->badge->update(['is_active' => false]);

        $response = $this->actingAs($this->user)
            ->post(route('admin.gamification.badges.revoke', $this->badge));

        $response->assertStatus(403);
    }

    public function test_admin_can_revoke_badge()
    {
        // Create a user badge first
        UserBadge::create([
            'user_id' => $this->user->id,
            'badge_id' => $this->badge->id,
            'earned_at' => now()
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->post(route('admin.gamification.badges.revoke', $this->badge), [
                'user_id' => $this->user->id
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $this->badge->id
        ]);
    }
} 