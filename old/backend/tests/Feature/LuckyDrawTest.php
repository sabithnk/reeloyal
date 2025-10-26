<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'prize_pool' => 1000,
            'ticket_price' => 10,
            'max_tickets_per_user' => 5,
            'winning_criteria' => ['type' => 'random'],
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function user_can_purchase_tickets()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 3);

        $this->assertCount(3, $tickets);
        $this->assertInstanceOf(LuckyDrawTicket::class, $tickets->first());
        $this->assertEquals($this->user->id, $tickets->first()->user_id);
        $this->assertEquals($this->luckyDraw->id, $tickets->first()->lucky_draw_id);
    }

    /** @test */
    public function user_cannot_purchase_more_than_max_tickets()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 6);

        $this->assertNull($tickets);
    }

    /** @test */
    public function ticket_numbers_are_unique()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 3);
        $ticketNumbers = $tickets->pluck('ticket_number')->toArray();

        $this->assertCount(3, array_unique($ticketNumbers));
    }

    /** @test */
    public function lucky_draw_can_draw_winners()
    {
        // Purchase tickets for multiple users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $this->luckyDraw->purchaseTickets($user1, 2);
        $this->luckyDraw->purchaseTickets($user2, 2);
        $this->luckyDraw->purchaseTickets($user3, 2);

        $winners = $this->luckyDraw->drawWinners();

        $this->assertNotEmpty($winners);
        $this->assertContainsOnlyInstancesOf(LuckyDrawTicket::class, $winners);
    }

    /** @test */
    public function winning_tickets_have_prize_amount()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 3);
        $winners = $this->luckyDraw->drawWinners();

        foreach ($winners as $ticket) {
            $this->assertGreaterThan(0, $ticket->prize_amount);
            $this->assertNotNull($ticket->won_at);
        }
    }

    /** @test */
    public function non_winning_tickets_have_no_prize()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 3);
        $winners = $this->luckyDraw->drawWinners();
        $winningTicketIds = $winners->pluck('id')->toArray();

        $nonWinningTickets = $tickets->whereNotIn('id', $winningTicketIds);
        foreach ($nonWinningTickets as $ticket) {
            $this->assertEquals(0, $ticket->prize_amount);
            $this->assertNull($ticket->won_at);
        }
    }

    /** @test */
    public function user_can_check_their_tickets()
    {
        $tickets = $this->luckyDraw->purchaseTickets($this->user, 3);
        $userTickets = $this->luckyDraw->tickets()
            ->where('user_id', $this->user->id)
            ->get();

        $this->assertCount(3, $userTickets);
        $this->assertEquals(
            $tickets->pluck('ticket_number')->sort()->values()->toArray(),
            $userTickets->pluck('ticket_number')->sort()->values()->toArray()
        );
    }
} 