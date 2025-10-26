<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GamificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $service;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = app(GamificationService::class);
        $this->user = User::factory()->create();
    }

    public function test_can_get_active_tasks()
    {
        // Create active task
        $activeTask = Task::create([
            'name' => 'Active Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'visit',
            'target_value' => 5,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ]);

        // Create inactive task
        Task::create([
            'name' => 'Inactive Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'visit',
            'target_value' => 5,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => false
        ]);

        $tasks = $this->service->getActiveTasks($this->user);

        $this->assertCount(1, $tasks);
        $this->assertEquals($activeTask->id, $tasks->first()->id);
    }

    public function test_can_update_task_progress()
    {
        $task = Task::create([
            'name' => 'Test Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'visit',
            'target_value' => 5,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ]);

        $this->service->updateTaskProgress($this->user, $task, 3);

        $this->assertDatabaseHas('user_tasks', [
            'user_id' => $this->user->id,
            'task_id' => $task->id,
            'progress' => 3,
            'is_completed' => false
        ]);
    }

    public function test_can_award_badge()
    {
        $badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image_path' => 'badges/test.png',
            'criteria_type' => 'tasks',
            'threshold' => 5,
            'is_active' => true
        ]);

        $this->service->awardBadge($this->user, $badge);

        $this->assertDatabaseHas('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id
        ]);
    }

    public function test_can_purchase_lucky_draw_ticket()
    {
        $luckyDraw = LuckyDraw::create([
            'name' => 'Test Lucky Draw',
            'description' => 'Test Description',
            'prize' => 'Test Prize',
            'ticket_price' => 100,
            'max_tickets' => 100,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ]);

        $this->service->purchaseLuckyDrawTicket($this->user, $luckyDraw);

        $this->assertDatabaseHas('lucky_draw_tickets', [
            'user_id' => $this->user->id,
            'lucky_draw_id' => $luckyDraw->id
        ]);
    }

    public function test_can_get_user_dashboard()
    {
        $dashboard = $this->service->getUserDashboard($this->user);

        $this->assertIsArray($dashboard);
        $this->assertArrayHasKey('total_points', $dashboard);
        $this->assertArrayHasKey('completed_tasks', $dashboard);
        $this->assertArrayHasKey('badges_earned', $dashboard);
        $this->assertArrayHasKey('lucky_draw_wins', $dashboard);
        $this->assertArrayHasKey('active_tasks', $dashboard);
        $this->assertArrayHasKey('recent_badges', $dashboard);
        $this->assertArrayHasKey('active_lucky_draws', $dashboard);
    }
} 