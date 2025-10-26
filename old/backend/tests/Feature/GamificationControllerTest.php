<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GamificationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
    }

    public function test_user_can_view_dashboard()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.dashboard'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.dashboard')
            ->assertViewHas([
                'totalPoints',
                'completedTasks',
                'badgesEarned',
                'luckyDrawWins',
                'activeTasks',
                'recentBadges',
                'activeLuckyDraws'
            ]);
    }

    public function test_user_can_view_tasks()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.tasks'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.tasks')
            ->assertViewHas('tasks');
    }

    public function test_user_can_view_badges()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.badges'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.badges')
            ->assertViewHas('badges');
    }

    public function test_user_can_view_lucky_draws()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.lucky-draws'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.lucky-draws')
            ->assertViewHas('luckyDraws');
    }

    public function test_user_can_update_task_progress()
    {
        $task = Task::factory()->create([
            'is_active' => true
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.tasks.progress', $task), [
                'progress' => 3
            ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Progress updated successfully']);

        $this->assertDatabaseHas('user_tasks', [
            'user_id' => $this->user->id,
            'task_id' => $task->id,
            'progress' => 3
        ]);
    }

    public function test_user_can_purchase_lucky_draw_ticket()
    {
        $luckyDraw = LuckyDraw::factory()->create([
            'is_active' => true,
            'ticket_price' => 100,
            'max_tickets' => 100
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.purchase', $luckyDraw));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Ticket purchased successfully']);

        $this->assertDatabaseHas('lucky_draw_tickets', [
            'user_id' => $this->user->id,
            'lucky_draw_id' => $luckyDraw->id
        ]);
    }

    public function test_user_cannot_purchase_ticket_for_inactive_draw()
    {
        $luckyDraw = LuckyDraw::factory()->create([
            'is_active' => false
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.purchase', $luckyDraw));

        $response->assertStatus(400)
            ->assertJson(['message' => 'This lucky draw is not active']);
    }

    public function test_user_cannot_purchase_ticket_when_max_tickets_reached()
    {
        $luckyDraw = LuckyDraw::factory()->create([
            'is_active' => true,
            'max_tickets' => 1
        ]);

        // Create a ticket for another user
        LuckyDrawTicket::create([
            'user_id' => User::factory()->create()->id,
            'lucky_draw_id' => $luckyDraw->id,
            'ticket_number' => 1
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.purchase', $luckyDraw));

        $response->assertStatus(400)
            ->assertJson(['message' => 'Maximum tickets reached for this lucky draw']);
    }

    public function test_guest_cannot_access_gamification_features()
    {
        $response = $this->get(route('gamification.dashboard'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('gamification.tasks'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('gamification.badges'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('gamification.lucky-draws'));
        $response->assertRedirect(route('login'));
    }
} 