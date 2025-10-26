<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GamificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->service = new GamificationService();
    }

    /** @test */
    public function it_can_get_available_tasks()
    {
        Task::create([
            'name' => 'Active Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);

        Task::create([
            'name' => 'Inactive Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => false,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);

        $tasks = $this->service->getAvailableTasks($this->user);

        $this->assertCount(1, $tasks);
        $this->assertEquals('Active Task', $tasks->first()->name);
    }

    /** @test */
    public function it_can_get_completed_tasks()
    {
        $task = Task::create([
            'name' => 'Test Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);

        $userTask = $task->startForUser($this->user);
        $task->updateUserProgress($this->user, ['current_value' => 1000]);

        $tasks = $this->service->getCompletedTasks($this->user);

        $this->assertCount(1, $tasks);
        $this->assertEquals('Test Task', $tasks->first()->name);
    }

    /** @test */
    public function it_can_get_earned_badges()
    {
        $badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ]);

        $badge->awardToUser($this->user);

        $badges = $this->service->getEarnedBadges($this->user);

        $this->assertCount(1, $badges);
        $this->assertEquals('Test Badge', $badges->first()->name);
    }

    /** @test */
    public function it_can_get_available_badges()
    {
        Badge::create([
            'name' => 'Available Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ]);

        Badge::create([
            'name' => 'Earned Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ])->awardToUser($this->user);

        Badge::create([
            'name' => 'Inactive Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => false,
        ]);

        $badges = $this->service->getAvailableBadges($this->user);

        $this->assertCount(1, $badges);
        $this->assertEquals('Available Badge', $badges->first()->name);
    }

    /** @test */
    public function it_can_check_and_award_badges()
    {
        $badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ]);

        $this->user->points = 1000;
        $this->user->save();

        $awardedBadges = $this->service->checkAndAwardBadges($this->user);

        $this->assertCount(1, $awardedBadges);
        $this->assertEquals('Test Badge', $awardedBadges->first()->name);
    }

    /** @test */
    public function it_can_get_active_lucky_draws()
    {
        LuckyDraw::create([
            'name' => 'Active Draw',
            'description' => 'Test Description',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => true,
        ]);

        LuckyDraw::create([
            'name' => 'Inactive Draw',
            'description' => 'Test Description',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => false,
        ]);

        $draws = $this->service->getActiveLuckyDraws();

        $this->assertCount(1, $draws);
        $this->assertEquals('Active Draw', $draws->first()->name);
    }

    /** @test */
    public function it_can_get_user_stats()
    {
        // Create and complete a task
        $task = Task::create([
            'name' => 'Test Task',
            'description' => 'Test Description',
            'points' => 100,
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
        ]);
        $userTask = $task->startForUser($this->user);
        $task->updateUserProgress($this->user, ['current_value' => 1000]);

        // Award a badge
        $badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ]);
        $badge->awardToUser($this->user);

        // Create and purchase lucky draw tickets
        $luckyDraw = LuckyDraw::create([
            'name' => 'Test Draw',
            'description' => 'Test Description',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => true,
        ]);
        $luckyDraw->purchaseTickets($this->user, 3);

        $stats = $this->service->getUserStats($this->user);

        $this->assertEquals(100, $stats['total_points']);
        $this->assertEquals(1, $stats['completed_tasks']);
        $this->assertEquals(0, $stats['available_tasks']);
        $this->assertEquals(1, $stats['earned_badges']);
        $this->assertEquals(0, $stats['available_badges']);
        $this->assertEquals(1, $stats['active_lucky_draws']);
        $this->assertEquals(3, $stats['total_tickets']);
        $this->assertEquals(0, $stats['winning_tickets']);
    }
} 