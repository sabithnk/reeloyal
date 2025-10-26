<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Badge;
use App\Models\UserBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
            'image_url' => 'test.jpg',
            'criteria' => ['type' => 'points', 'value' => 1000],
            'points_required' => 1000,
            'is_active' => true,
        ]);
    }

    /** @test */
    public function badge_can_be_awarded_to_user()
    {
        $userBadge = $this->badge->awardToUser($this->user);

        $this->assertInstanceOf(UserBadge::class, $userBadge);
        $this->assertEquals($this->user->id, $userBadge->user_id);
        $this->assertEquals($this->badge->id, $userBadge->badge_id);
    }

    /** @test */
    public function user_cannot_earn_badge_twice()
    {
        $this->badge->awardToUser($this->user);
        $userBadge = $this->badge->awardToUser($this->user);

        $this->assertNull($userBadge);
    }

    /** @test */
    public function badge_eligibility_is_checked_correctly()
    {
        $this->user->points = 500;
        $this->user->save();

        $this->assertFalse($this->badge->checkUserEligibility($this->user));

        $this->user->points = 1000;
        $this->user->save();

        $this->assertTrue($this->badge->checkUserEligibility($this->user));
    }

    /** @test */
    public function inactive_badge_cannot_be_earned()
    {
        $this->badge->is_active = false;
        $this->badge->save();

        $this->assertFalse($this->badge->checkUserEligibility($this->user));
    }

    /** @test */
    public function user_can_check_if_they_have_earned_badge()
    {
        $this->assertFalse($this->badge->hasUserEarned($this->user));

        $this->badge->awardToUser($this->user);

        $this->assertTrue($this->badge->hasUserEarned($this->user));
    }

    /** @test */
    public function badge_award_date_is_recorded()
    {
        $userBadge = $this->badge->awardToUser($this->user);

        $this->assertNotNull($userBadge->awarded_at);
        $this->assertInstanceOf(\DateTime::class, $userBadge->awarded_at);
    }
} 