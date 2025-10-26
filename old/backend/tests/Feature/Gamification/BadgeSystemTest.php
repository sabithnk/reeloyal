<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Badge;
use App\Models\UserBadge;
use App\Services\BadgeAwardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

class BadgeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $badgeAwardingService;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->badgeAwardingService = app(BadgeAwardingService::class);
        
        Notification::fake();
    }

    /** @test */
    public function it_can_award_badge_for_basic_verification()
    {
        // Create a basic verification badge
        $badge = Badge::create([
            'name' => 'Verified User',
            'description' => 'Complete basic verification',
            'image_url' => 'badges/verified.png',
            'type' => 'verification',
            'criteria' => ['type' => 'basic_verification'],
            'tier' => 1,
            'order' => 1
        ]);

        // Trigger badge check
        $this->badgeAwardingService->checkAndAwardBadges($this->user, 'verification', [
            'type' => 'basic'
        ]);

        // Assert badge was awarded
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id
        ]);

        // Assert notification was sent
        Notification::assertSentTo(
            $this->user,
            \App\Notifications\BadgeEarned::class
        );
    }

    /** @test */
    public function it_can_award_badge_for_transaction_milestone()
    {
        // Create a transaction milestone badge
        $badge = Badge::create([
            'name' => 'First Purchase',
            'description' => 'Complete your first transaction',
            'image_url' => 'badges/first-purchase.png',
            'type' => 'transaction',
            'criteria' => ['min_transactions' => 1],
            'tier' => 1,
            'order' => 1
        ]);

        // Create a completed transaction
        $this->user->transactions()->create([
            'amount' => 100,
            'status' => 'completed',
            'type' => 'purchase'
        ]);

        // Trigger badge check
        $this->badgeAwardingService->checkAndAwardBadges($this->user, 'transaction', [
            'amount' => 100
        ]);

        // Assert badge was awarded
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id
        ]);
    }

    /** @test */
    public function it_can_award_badge_for_friend_invitation()
    {
        // Create a friend invitation badge
        $badge = Badge::create([
            'name' => 'Social Butterfly',
            'description' => 'Invite 5 friends who verify their accounts',
            'image_url' => 'badges/social-butterfly.png',
            'type' => 'invitation',
            'criteria' => ['min_invites' => 5],
            'tier' => 2,
            'order' => 1
        ]);

        // Create 5 verified invited friends
        for ($i = 0; $i < 5; $i++) {
            $friend = User::factory()->create(['is_verified' => true]);
            $this->user->invitedFriends()->attach($friend->id);
        }

        // Trigger badge check
        $this->badgeAwardingService->checkAndAwardBadges($this->user, 'invitation', []);

        // Assert badge was awarded
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id
        ]);
    }

    /** @test */
    public function it_does_not_award_badge_twice()
    {
        // Create a badge
        $badge = Badge::create([
            'name' => 'Test Badge',
            'description' => 'Test badge description',
            'image_url' => 'badges/test.png',
            'type' => 'verification',
            'criteria' => ['type' => 'basic_verification'],
            'tier' => 1,
            'order' => 1
        ]);

        // Award badge first time
        $this->badgeAwardingService->checkAndAwardBadges($this->user, 'verification', [
            'type' => 'basic'
        ]);

        // Try to award badge again
        $this->badgeAwardingService->checkAndAwardBadges($this->user, 'verification', [
            'type' => 'basic'
        ]);

        // Assert only one badge was awarded
        $this->assertCount(1, UserBadge::where('user_id', $this->user->id)
            ->where('badge_id', $badge->id)
            ->get());
    }

    /** @test */
    public function it_can_get_user_badges()
    {
        // Create some badges
        $badges = Badge::factory()->count(3)->create();

        // Award badges to user
        foreach ($badges as $badge) {
            UserBadge::create([
                'user_id' => $this->user->id,
                'badge_id' => $badge->id,
                'awarded_at' => now()
            ]);
        }

        // Get user badges
        $userBadges = $this->badgeAwardingService->getUserBadges($this->user);

        // Assert correct number of badges
        $this->assertCount(3, $userBadges);
    }
} 