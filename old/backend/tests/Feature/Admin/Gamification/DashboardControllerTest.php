<?php

namespace Tests\Feature\Admin\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_view_dashboard()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.dashboard'));

        $response->assertStatus(200)
            ->assertViewIs('admin.gamification.dashboard')
            ->assertViewHas(['totalPoints', 'activeTasks', 'badgesEarned', 'activeLuckyDraws']);
    }

    public function test_non_admin_cannot_view_dashboard()
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)
            ->get(route('admin.gamification.dashboard'));

        $response->assertStatus(403);
    }

    public function test_dashboard_shows_correct_statistics()
    {
        // Create some test data
        Task::factory()->count(3)->create(['is_active' => true]);
        Badge::factory()->count(2)->create(['is_active' => true]);
        LuckyDraw::factory()->count(2)->create(['is_active' => true]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.dashboard'));

        $response->assertStatus(200)
            ->assertViewHas('activeTasks', 3)
            ->assertViewHas('badgesEarned', 2)
            ->assertViewHas('activeLuckyDraws', 2);
    }

    public function test_dashboard_shows_recent_activities()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.dashboard'));

        $response->assertStatus(200)
            ->assertViewHas('recentActivities');
    }

    public function test_dashboard_shows_top_users()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.dashboard'));

        $response->assertStatus(200)
            ->assertViewHas('topUsers');
    }
} 