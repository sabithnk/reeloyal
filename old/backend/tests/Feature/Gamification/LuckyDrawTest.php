<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LuckyDrawTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $luckyDraw;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->luckyDraw = LuckyDraw::create([
            'name' => 'Test Lucky Draw',
            'description' => 'Test Description',
            'prize' => 'Test Prize',
            'ticket_price' => 100,
            'max_tickets' => 100,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'is_active' => true
        ]);
    }

    public function test_user_can_view_lucky_draws()
    {
        $response = $this->actingAs($this->user)
            ->get(route('gamification.lucky-draws'));

        $response->assertStatus(200)
            ->assertViewIs('gamification.lucky-draws')
            ->assertViewHas('luckyDraws');
    }

    public function test_user_can_purchase_ticket()
    {
        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.tickets', $this->luckyDraw));

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('lucky_draw_tickets', [
            'user_id' => $this->user->id,
            'lucky_draw_id' => $this->luckyDraw->id
        ]);
    }

    public function test_user_cannot_purchase_ticket_for_inactive_draw()
    {
        $this->luckyDraw->update(['is_active' => false]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.tickets', $this->luckyDraw));

        $response->assertStatus(403);
    }

    public function test_user_cannot_purchase_ticket_for_expired_draw()
    {
        $this->luckyDraw->update(['end_date' => now()->subDay()]);

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.tickets', $this->luckyDraw));

        $response->assertStatus(403);
    }

    public function test_user_cannot_purchase_ticket_when_max_tickets_reached()
    {
        // Create max tickets
        for ($i = 0; $i < $this->luckyDraw->max_tickets; $i++) {
            LuckyDrawTicket::create([
                'user_id' => User::factory()->create()->id,
                'lucky_draw_id' => $this->luckyDraw->id,
                'ticket_number' => 'TICKET-' . ($i + 1),
                'purchased_at' => now()
            ]);
        }

        $response = $this->actingAs($this->user)
            ->post(route('gamification.lucky-draws.tickets', $this->luckyDraw));

        $response->assertStatus(403);
    }

    public function test_admin_can_draw_winners()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Create some tickets
        for ($i = 0; $i < 10; $i++) {
            LuckyDrawTicket::create([
                'user_id' => User::factory()->create()->id,
                'lucky_draw_id' => $this->luckyDraw->id,
                'ticket_number' => 'TICKET-' . ($i + 1),
                'purchased_at' => now()
            ]);
        }

        $response = $this->actingAs($admin)
            ->post(route('admin.gamification.lucky-draws.draw', $this->luckyDraw));

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('lucky_draw_tickets', [
            'lucky_draw_id' => $this->luckyDraw->id,
            'is_winner' => true
        ]);
    }
} 