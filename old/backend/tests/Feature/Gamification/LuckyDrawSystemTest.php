<?php

namespace Tests\Feature\Gamification;

use Tests\TestCase;
use App\Models\User;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use App\Services\LuckyDrawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

class LuckyDrawSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $luckyDrawService;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->luckyDrawService = app(LuckyDrawService::class);
        
        Notification::fake();
    }

    /** @test */
    public function it_can_generate_lucky_draw_ticket()
    {
        // Create a lucky draw
        $draw = LuckyDraw::create([
            'title' => 'Test Draw',
            'description' => 'Test draw description',
            'prize_pool' => 1000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 100,
            'max_tickets_per_user' => 1,
            'max_tickets' => 100
        ]);

        // Generate ticket
        $ticket = $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            1,
            150
        );

        // Assert ticket was created
        $this->assertDatabaseHas('lucky_draw_tickets', [
            'user_id' => $this->user->id,
            'lucky_draw_id' => $draw->id,
            'ticket_number' => $ticket->ticket_number
        ]);
    }

    /** @test */
    public function it_respects_max_tickets_per_user()
    {
        // Create a lucky draw
        $draw = LuckyDraw::create([
            'title' => 'Test Draw',
            'description' => 'Test draw description',
            'prize_pool' => 1000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 100,
            'max_tickets_per_user' => 2,
            'max_tickets' => 100
        ]);

        // Generate first ticket
        $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            1,
            150
        );

        // Generate second ticket
        $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            2,
            200
        );

        // Try to generate third ticket
        $this->expectException(\Exception::class);
        $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            3,
            250
        );
    }

    /** @test */
    public function it_can_execute_lucky_draw()
    {
        // Create a lucky draw
        $draw = LuckyDraw::create([
            'title' => 'Test Draw',
            'description' => 'Test draw description',
            'prize_pool' => 1000,
            'start_date' => now()->subDays(7),
            'end_date' => now(),
            'ticket_price' => 0,
            'min_purchase_value' => 100,
            'max_tickets_per_user' => 1,
            'max_tickets' => 100
        ]);

        // Create some tickets
        $users = User::factory()->count(10)->create();
        foreach ($users as $user) {
            LuckyDrawTicket::create([
                'user_id' => $user->id,
                'lucky_draw_id' => $draw->id,
                'ticket_number' => uniqid(),
                'purchase_value' => 150,
                'source_type' => 'transaction',
                'source_id' => 1
            ]);
        }

        // Execute draw
        $this->luckyDrawService->executeLuckyDraw($draw);

        // Assert winners were selected
        $winners = LuckyDrawTicket::where('lucky_draw_id', $draw->id)
            ->where('is_winner', true)
            ->get();

        $this->assertCount(3, $winners);

        // Assert notifications were sent
        Notification::assertSentTo(
            $winners->pluck('user'),
            \App\Notifications\LuckyDrawWon::class
        );

        // Assert draw was marked as executed
        $this->assertTrue($draw->fresh()->is_executed);
    }

    /** @test */
    public function it_can_get_active_lucky_draws()
    {
        // Create some lucky draws
        LuckyDraw::create([
            'title' => 'Active Draw 1',
            'description' => 'Test draw 1',
            'prize_pool' => 1000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 100,
            'max_tickets_per_user' => 1,
            'max_tickets' => 100
        ]);

        LuckyDraw::create([
            'title' => 'Active Draw 2',
            'description' => 'Test draw 2',
            'prize_pool' => 2000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 200,
            'max_tickets_per_user' => 1,
            'max_tickets' => 100
        ]);

        // Create an expired draw
        LuckyDraw::create([
            'title' => 'Expired Draw',
            'description' => 'Test draw 3',
            'prize_pool' => 3000,
            'start_date' => now()->subDays(14),
            'end_date' => now()->subDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 300,
            'max_tickets_per_user' => 1,
            'max_tickets' => 100
        ]);

        // Get active draws
        $activeDraws = $this->luckyDrawService->getActiveLuckyDraws();

        // Assert correct number of active draws
        $this->assertCount(2, $activeDraws);
    }

    /** @test */
    public function it_can_get_user_lucky_draw_tickets()
    {
        // Create a lucky draw
        $draw = LuckyDraw::create([
            'title' => 'Test Draw',
            'description' => 'Test draw description',
            'prize_pool' => 1000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'ticket_price' => 0,
            'min_purchase_value' => 100,
            'max_tickets_per_user' => 2,
            'max_tickets' => 100
        ]);

        // Generate tickets
        $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            1,
            150
        );

        $this->luckyDrawService->generateLuckyDrawTicket(
            $this->user,
            'transaction',
            2,
            200
        );

        // Get user tickets
        $tickets = $this->luckyDrawService->getUserLuckyDrawTickets($this->user);

        // Assert correct number of tickets
        $this->assertCount(2, $tickets);
    }
} 