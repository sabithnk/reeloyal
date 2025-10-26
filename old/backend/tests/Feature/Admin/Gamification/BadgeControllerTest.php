<?php

namespace Tests\Feature\Admin\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\Badge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BadgeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['is_admin' => true]);
        Storage::fake('public');
    }

    public function test_admin_can_view_badges()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.badges.index'));

        $response->assertStatus(200)
            ->assertViewIs('admin.gamification.badges.index');
    }

    public function test_admin_can_create_badge()
    {
        $image = UploadedFile::fake()->image('badge.png');
        
        $badgeData = [
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'image' => $image,
            'criteria_type' => 'tasks',
            'threshold' => 5,
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.badges.store'), $badgeData);

        $response->assertRedirect(route('admin.gamification.badges.index'));
        
        $this->assertDatabaseHas('badges', [
            'name' => 'Test Badge',
            'description' => 'Test Description',
            'criteria_type' => 'tasks',
            'threshold' => 5,
            'is_active' => true
        ]);

        Storage::disk('public')->assertExists('badges/' . $image->hashName());
    }

    public function test_admin_can_update_badge()
    {
        $badge = Badge::factory()->create();
        $newImage = UploadedFile::fake()->image('new-badge.png');
        
        $updateData = [
            'name' => 'Updated Badge',
            'description' => 'Updated Description',
            'image' => $newImage,
            'criteria_type' => 'points',
            'threshold' => 1000,
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.gamification.badges.update', $badge), $updateData);

        $response->assertRedirect(route('admin.gamification.badges.index'));
        
        $this->assertDatabaseHas('badges', [
            'id' => $badge->id,
            'name' => 'Updated Badge',
            'description' => 'Updated Description',
            'criteria_type' => 'points',
            'threshold' => 1000,
            'is_active' => true
        ]);

        Storage::disk('public')->assertExists('badges/' . $newImage->hashName());
    }

    public function test_admin_can_delete_badge()
    {
        $badge = Badge::factory()->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.gamification.badges.destroy', $badge));

        $response->assertRedirect(route('admin.gamification.badges.index'));
        $this->assertDatabaseMissing('badges', ['id' => $badge->id]);
    }

    public function test_admin_can_revoke_badge()
    {
        $badge = Badge::factory()->create();
        $user = User::factory()->create();
        
        // Award badge to user
        $badge->users()->attach($user->id, ['awarded_at' => now()]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.badges.revoke', $badge), [
                'user_id' => $user->id
            ]);

        $response->assertRedirect(route('admin.gamification.badges.index'));
        $this->assertDatabaseMissing('user_badges', [
            'user_id' => $user->id,
            'badge_id' => $badge->id
        ]);
    }

    public function test_non_admin_cannot_access_badges()
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)
            ->get(route('admin.gamification.badges.index'));

        $response->assertStatus(403);
    }
} 