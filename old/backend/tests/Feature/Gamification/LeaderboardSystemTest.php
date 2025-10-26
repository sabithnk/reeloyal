<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Leaderboard;
use App\Models\LeaderboardEntry;
use App\Services\LeaderboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

class LeaderboardSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $leaderboardService;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->leaderboardService = app(LeaderboardService::class);
        
        Notification::fake();
    }

    /** @test */
    public function it_can_create_leaderboard()
    {
        $leaderboard = $this->leaderboardService->createLeaderboard([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 10
        ]);

        $this->assertDatabaseHas('leaderboards', [
            'id' => $leaderboard->id,
            'title' => 'Test Leaderboard',
            'type' => 'points'
        ]);
    }

    /** @test */
    public function it_can_update_user_score()
    {
        // Create leaderboard
        $leaderboard = Leaderboard::create([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 10
        ]);

        // Update user score
        $this->leaderboardService->updateUserScore(
            $this->user,
            $leaderboard,
            100
        );

        // Assert entry was created
        $this->assertDatabaseHas('leaderboard_entries', [
            'user_id' => $this->user->id,
            'leaderboard_id' => $leaderboard->id,
            'score' => 100
        ]);
    }

    /** @test */
    public function it_can_update_leaderboard_rankings()
    {
        // Create leaderboard
        $leaderboard = Leaderboard::create([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 10
        ]);

        // Create some users with scores
        $users = User::factory()->count(5)->create();
        foreach ($users as $index => $user) {
            LeaderboardEntry::create([
                'user_id' => $user->id,
                'leaderboard_id' => $leaderboard->id,
                'score' => 100 * ($index + 1)
            ]);
        }

        // Update rankings
        $this->leaderboardService->updateLeaderboardRankings($leaderboard);

        // Get entries ordered by rank
        $entries = LeaderboardEntry::where('leaderboard_id', $leaderboard->id)
            ->orderBy('rank')
            ->get();

        // Assert correct ranking
        $this->assertEquals(5, $entries[0]->rank); // Highest score
        $this->assertEquals(1, $entries[4]->rank); // Lowest score
    }

    /** @test */
    public function it_sends_notification_for_top_rank_achievement()
    {
        // Create leaderboard
        $leaderboard = Leaderboard::create([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 3
        ]);

        // Create some users with scores
        $users = User::factory()->count(5)->create();
        foreach ($users as $index => $user) {
            LeaderboardEntry::create([
                'user_id' => $user->id,
                'leaderboard_id' => $leaderboard->id,
                'score' => 100 * ($index + 1)
            ]);
        }

        // Update rankings
        $this->leaderboardService->updateLeaderboardRankings($leaderboard);

        // Assert notifications were sent to top 3
        Notification::assertSentTo(
            $users->take(3),
            \App\Notifications\LeaderboardAchievement::class
        );
    }

    /** @test */
    public function it_can_get_leaderboard_standings()
    {
        // Create leaderboard
        $leaderboard = Leaderboard::create([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 10
        ]);

        // Create some users with scores
        $users = User::factory()->count(5)->create();
        foreach ($users as $index => $user) {
            LeaderboardEntry::create([
                'user_id' => $user->id,
                'leaderboard_id' => $leaderboard->id,
                'score' => 100 * ($index + 1)
            ]);
        }

        // Update rankings
        $this->leaderboardService->updateLeaderboardRankings($leaderboard);

        // Get standings
        $standings = $this->leaderboardService->getLeaderboardStandings($leaderboard);

        // Assert correct number of entries
        $this->assertCount(5, $standings);

        // Assert correct order
        $this->assertEquals(500, $standings[0]->score); // Highest score
        $this->assertEquals(100, $standings[4]->score); // Lowest score
    }

    /** @test */
    public function it_can_get_user_leaderboard_position()
    {
        // Create leaderboard
        $leaderboard = Leaderboard::create([
            'title' => 'Test Leaderboard',
            'description' => 'Test leaderboard description',
            'type' => 'points',
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'min_rank' => 1,
            'max_rank' => 10
        ]);

        // Create some users with scores
        $users = User::factory()->count(5)->create();
        foreach ($users as $index => $user) {
            LeaderboardEntry::create([
                'user_id' => $user->id,
                'leaderboard_id' => $leaderboard->id,
                'score' => 100 * ($index + 1)
            ]);
        }

        // Update rankings
        $this->leaderboardService->updateLeaderboardRankings($leaderboard);

        // Get user position
        $position = $this->leaderboardService->getUserLeaderboardPosition(
            $this->user,
            $leaderboard
        );

        // Assert position is correct
        $this->assertNotNull($position);
        $this->assertIsInt($position->rank);
    }
} 