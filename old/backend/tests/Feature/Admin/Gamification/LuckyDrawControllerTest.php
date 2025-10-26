<?php

namespace Tests\Feature\Admin\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LuckyDrawControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_view_lucky_draws()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.gamification.lucky-draws.index'));

        $response->assertStatus(200)
            ->assertViewIs('admin.gamification.lucky-draws.index');
    }

    public function test_admin_can_create_lucky_draw()
    {
        $luckyDrawData = [
            'name' => 'Test Lucky Draw',
            'description' => 'Test Description',
            'prize' => 'Test Prize',
            'ticket_price' => 100,
            'max_tickets' => 100,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.lucky-draws.store'), $luckyDrawData);

        $response->assertRedirect(route('admin.gamification.lucky-draws.index'));
        $this->assertDatabaseHas('lucky_draws', $luckyDrawData);
    }

    public function test_admin_can_update_lucky_draw()
    {
        $luckyDraw = LuckyDraw::factory()->create();
        $updateData = [
            'name' => 'Updated Lucky Draw',
            'description' => 'Updated Description',
            'prize' => 'Updated Prize',
            'ticket_price' => 200,
            'max_tickets' => 200,
            'start_date' => now(),
            'end_date' => now()->addDays(60),
            'is_active' => true
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.gamification.lucky-draws.update', $luckyDraw), $updateData);

        $response->assertRedirect(route('admin.gamification.lucky-draws.index'));
        $this->assertDatabaseHas('lucky_draws', $updateData);
    }

    public function test_admin_can_delete_lucky_draw()
    {
        $luckyDraw = LuckyDraw::factory()->create();

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.gamification.lucky-draws.destroy', $luckyDraw));

        $response->assertRedirect(route('admin.gamification.lucky-draws.index'));
        $this->assertDatabaseMissing('lucky_draws', ['id' => $luckyDraw->id]);
    }

    public function test_admin_can_draw_winners()
    {
        $luckyDraw = LuckyDraw::factory()->create([
            'max_tickets' => 10,
            'is_active' => true
        ]);

        // Create some users and tickets
        $users = User::factory()->count(5)->create();
        foreach ($users as $user) {
            LuckyDrawTicket::create([
                'user_id' => $user->id,
                'lucky_draw_id' => $luckyDraw->id,
                'ticket_number' => rand(1, 1000)
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.lucky-draws.draw', $luckyDraw));

        $response->assertStatus(200)
            ->assertJsonStructure(['winners']);

        $this->assertDatabaseHas('lucky_draws', [
            'id' => $luckyDraw->id,
            'is_active' => false
        ]);
    }

    public function test_admin_cannot_draw_winners_for_inactive_draw()
    {
        $luckyDraw = LuckyDraw::factory()->create([
            'is_active' => false
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.gamification.lucky-draws.draw', $luckyDraw));

        $response->assertStatus(400)
            ->assertJson(['message' => 'This lucky draw is not active']);
    }

    public function test_non_admin_cannot_access_lucky_draws()
    {
        $user = User::factory()->create(['is_admin' => false]);

        $response = $this->actingAs($user)
            ->get(route('admin.gamification.lucky-draws.index'));

        $response->assertStatus(403);
    }
} 