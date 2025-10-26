<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Carbon\Carbon;

class GamificationIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->service = new GamificationService();
    }

    /** @test */
    public function complete_gamification_flow_works_correctly()
    {
        // 1. Create and complete a task
        $task = Task::create([
            'name' => 'Purchase Task',
            'description' => 'Make a purchase',
            'points' => 100,
            'type' => 'purchase',
            'target_value' => 1000,
            'is_active' => true,
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(30),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/gamification/tasks/{$task->id}/progress", [
                'progress_data' => ['current_value' => 1000],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'completed' => true,
            ]);

        // 2. Verify points were awarded
        $this->user->refresh();
        $this->assertEquals(100, $this->user->points);

        // 3. Create and award a badge
        $badge = Badge::create([
            'name' => 'First Purchase',
            'description' => 'Complete your first purchase',
            'image_url' => 'first-purchase.jpg',
            'criteria' => ['type' => 'points', 'value' => 100],
            'points_required' => 100,
            'is_active' => true,
        ]);

        $awardedBadges = $this->service->checkAndAwardBadges($this->user);
        $this->assertCount(1, $awardedBadges);
        $this->assertEquals('First Purchase', $awardedBadges->first()->name);

        // 4. Create and participate in a lucky draw
        $luckyDraw = LuckyDraw::create([
            'name' => 'Weekly Draw',
            'description' => 'Weekly lucky draw',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/gamification/lucky-draws/{$luckyDraw->id}/tickets", [
                'quantity' => 3,
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'tickets',
            ]);

        // 5. Draw winners
        $winners = $luckyDraw->drawWinners();
        $this->assertNotEmpty($winners);

        // 6. Check final dashboard state
        $response = $this->actingAs($this->user)
            ->getJson('/api/gamification/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stats' => [
                    'total_points',
                    'completed_tasks',
                    'earned_badges',
                    'total_tickets',
                    'winning_tickets',
                ],
                'recent_tasks',
                'recent_badges',
                'active_lucky_draws',
            ]);

        $dashboardData = $response->json();
        $this->assertEquals(100, $dashboardData['stats']['total_points']);
        $this->assertEquals(1, $dashboardData['stats']['completed_tasks']);
        $this->assertEquals(1, $dashboardData['stats']['earned_badges']);
        $this->assertEquals(3, $dashboardData['stats']['total_tickets']);
    }

    /** @test */
    public function multiple_tasks_and_badges_flow_works_correctly()
    {
        // 1. Create multiple tasks
        $tasks = collect([
            [
                'name' => 'First Purchase',
                'points' => 50,
                'target_value' => 500,
            ],
            [
                'name' => 'Second Purchase',
                'points' => 100,
                'target_value' => 1000,
            ],
            [
                'name' => 'Third Purchase',
                'points' => 200,
                'target_value' => 2000,
            ],
        ])->map(function ($taskData) {
            return Task::create(array_merge($taskData, [
                'description' => 'Test Description',
                'type' => 'purchase',
                'is_active' => true,
                'start_date' => Carbon::now(),
                'end_date' => Carbon::now()->addDays(30),
            ]));
        });

        // 2. Create badges with different point requirements
        $badges = collect([
            [
                'name' => 'Bronze Shopper',
                'points_required' => 50,
            ],
            [
                'name' => 'Silver Shopper',
                'points_required' => 150,
            ],
            [
                'name' => 'Gold Shopper',
                'points_required' => 350,
            ],
        ])->map(function ($badgeData) {
            return Badge::create(array_merge($badgeData, [
                'description' => 'Test Description',
                'image_url' => 'test.jpg',
                'criteria' => ['type' => 'points', 'value' => $badgeData['points_required']],
                'is_active' => true,
            ]));
        });

        // 3. Complete tasks one by one
        foreach ($tasks as $task) {
            $response = $this->actingAs($this->user)
                ->postJson("/api/gamification/tasks/{$task->id}/progress", [
                    'progress_data' => ['current_value' => $task->target_value],
                ]);

            $response->assertStatus(200)
                ->assertJson([
                    'completed' => true,
                ]);

            // 4. Check badges after each task
            $this->user->refresh();
            $awardedBadges = $this->service->checkAndAwardBadges($this->user);
            
            // 5. Verify correct badges are awarded
            $expectedBadgeCount = match ($this->user->points) {
                50 => 1,  // Bronze
                150 => 2, // Bronze + Silver
                350 => 3, // Bronze + Silver + Gold
                default => 0,
            };

            $this->assertCount($expectedBadgeCount, $awardedBadges);
        }

        // 6. Verify final state
        $this->user->refresh();
        $this->assertEquals(350, $this->user->points);

        $response = $this->actingAs($this->user)
            ->getJson('/api/gamification/dashboard');

        $dashboardData = $response->json();
        $this->assertEquals(350, $dashboardData['stats']['total_points']);
        $this->assertEquals(3, $dashboardData['stats']['completed_tasks']);
        $this->assertEquals(3, $dashboardData['stats']['earned_badges']);
    }

    /** @test */
    public function lucky_draw_with_multiple_users_works_correctly()
    {
        // 1. Create multiple users
        $users = collect([
            User::factory()->create(),
            User::factory()->create(),
            User::factory()->create(),
        ]);

        // 2. Create a lucky draw
        $luckyDraw = LuckyDraw::create([
            'name' => 'Multi-User Draw',
            'description' => 'Test Description',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => true,
        ]);

        // 3. Each user purchases tickets
        foreach ($users as $user) {
            $response = $this->actingAs($user)
                ->postJson("/api/gamification/lucky-draws/{$luckyDraw->id}/tickets", [
                    'quantity' => 3,
                ]);

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'tickets',
                ]);
        }

        // 4. Draw winners
        $winners = $luckyDraw->drawWinners();
        $this->assertNotEmpty($winners);

        // 5. Verify each user's tickets
        foreach ($users as $user) {
            $response = $this->actingAs($user)
                ->getJson('/api/gamification/my-tickets');

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'tickets',
                    'winning_tickets',
                ]);

            $ticketData = $response->json();
            $this->assertCount(3, $ticketData['tickets']);
        }

        // 6. Verify total prize distribution
        $totalPrizeAmount = $winners->sum('prize_amount');
        $this->assertEquals($luckyDraw->prize_pool, $totalPrizeAmount);
    }
} 