<?php

namespace App\Services;

use App\Models\User;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use App\Models\LuckyDrawWinner;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Event;
use App\Notifications\LuckyDrawWon;
use Illuminate\Support\Str;

class LuckyDrawService extends BaseService
{
    protected $gamificationService;
    protected $walletOperationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
        $this->walletOperationService = app(WalletOperationService::class);
    }

    /**
     * Generate lucky draw ticket
     */
    public function generateLuckyDrawTicket(User $user, $sourceType, $sourceId, $purchaseValue)
    {
        return $this->gamificationService->generateLuckyDrawTicket($user, $sourceType, $sourceId, $purchaseValue);
    }

    /**
     * Execute lucky draw
     */
    public function executeLuckyDraw(LuckyDraw $draw)
    {
        try {
            DB::beginTransaction();

            // Get all valid tickets
            $tickets = $draw->tickets()
                ->where('is_winner', false)
                ->get();

            if ($tickets->isEmpty()) {
                throw new \Exception('No valid tickets found for this draw');
            }

            // Calculate prize amounts
            $totalTickets = $tickets->count();
            $prizePool = $draw->prize_pool;
            $firstPrize = $prizePool * 0.5; // 50% of prize pool
            $secondPrize = $prizePool * 0.3; // 30% of prize pool
            $thirdPrize = $prizePool * 0.2; // 20% of prize pool

            // Select winners
            $winners = $tickets->random(3);
            
            // Award prizes
            foreach ($winners as $index => $ticket) {
                $prizeAmount = match($index) {
                    0 => $firstPrize,
                    1 => $secondPrize,
                    2 => $thirdPrize,
                    default => 0
                };

                // Mark ticket as winner
                $ticket->update([
                    'is_winner' => true,
                    'prize_amount' => $prizeAmount,
                    'awarded_at' => now()
                ]);

                // Credit prize to user's wallet
                $user = $ticket->user;
                $user->wallet->credit($prizeAmount, 'lucky_draw_prize', [
                    'lucky_draw_id' => $draw->id,
                    'ticket_id' => $ticket->id
                ]);

                // Send notification
                $user->notify(new LuckyDrawWon($draw, $prizeAmount));

                Log::info('Lucky draw winner', [
                    'lucky_draw_id' => $draw->id,
                    'user_id' => $user->id,
                    'ticket_id' => $ticket->id,
                    'prize_amount' => $prizeAmount
                ]);
            }

            // Mark draw as executed
            $draw->update([
                'is_executed' => true,
                'executed_at' => now()
            ]);

            DB::commit();
            return $draw;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to execute lucky draw', [
                'lucky_draw_id' => $draw->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get active lucky draws
     */
    public function getActiveLuckyDraws()
    {
        try {
            $draws = LuckyDraw::where('is_active', true)
                ->where('end_date', '>', now())
                ->get()
                ->map(function ($draw) {
                    return [
                        'id' => $draw->id,
                        'title' => $draw->title,
                        'description' => $draw->description,
                        'prize_pool' => $draw->prize_pool,
                        'start_date' => $draw->start_date,
                        'end_date' => $draw->end_date,
                        'ticket_price' => $draw->ticket_price,
                        'min_purchase_value' => $draw->min_purchase_value,
                        'max_tickets_per_user' => $draw->max_tickets_per_user,
                        'total_tickets' => $draw->tickets()->count(),
                        'remaining_tickets' => $draw->max_tickets - $draw->tickets()->count()
                    ];
                });

            return $draws;
        } catch (\Exception $e) {
            Log::error('Failed to get active lucky draws', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get user's lucky draw tickets
     */
    public function getUserLuckyDrawTickets(User $user)
    {
        try {
            $tickets = $user->luckyDrawTickets()
                ->with('luckyDraw')
                ->get()
                ->map(function ($ticket) {
                    return [
                        'id' => $ticket->id,
                        'lucky_draw' => [
                            'id' => $ticket->luckyDraw->id,
                            'title' => $ticket->luckyDraw->title,
                            'description' => $ticket->luckyDraw->description,
                            'prize_pool' => $ticket->luckyDraw->prize_pool,
                            'end_date' => $ticket->luckyDraw->end_date
                        ],
                        'ticket_number' => $ticket->ticket_number,
                        'purchase_value' => $ticket->purchase_value,
                        'source_type' => $ticket->source_type,
                        'source_id' => $ticket->source_id,
                        'created_at' => $ticket->created_at
                    ];
                });

            return $tickets;
        } catch (\Exception $e) {
            Log::error('Failed to get user lucky draw tickets', [
                'user' => $user,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create new lucky draw
     */
    public function createLuckyDraw($data)
    {
        try {
            DB::beginTransaction();

            $data['uuid'] = (string) Str::uuid();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            $draw = LuckyDraw::create($data);

            DB::commit();
            return $draw;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create lucky draw', [
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update lucky draw configuration
     */
    public function updateLuckyDrawConfiguration($drawId, $data)
    {
        try {
            DB::beginTransaction();

            $draw = LuckyDraw::findOrFail($drawId);
            $draw->update($data);

            DB::commit();
            return $draw;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update lucky draw configuration', [
                'draw_id' => $drawId,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Deactivate lucky draw
     */
    public function deactivateLuckyDraw($drawId)
    {
        try {
            DB::beginTransaction();

            $draw = LuckyDraw::findOrFail($drawId);
            $draw->is_active = false;
            $draw->save();

            DB::commit();
            return $draw;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to deactivate lucky draw', [
                'draw_id' => $drawId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get lucky draw winners
     */
    public function getLuckyDrawWinners($drawId)
    {
        try {
            $draw = LuckyDraw::findOrFail($drawId);
            
            $winners = $draw->tickets()
                ->with('user')
                ->where('is_winner', true)
                ->get()
                ->map(function ($ticket) {
                    return [
                        'user' => [
                            'id' => $ticket->user->id,
                            'name' => $ticket->user->name,
                            'avatar' => $ticket->user->avatar
                        ],
                        'ticket_number' => $ticket->ticket_number,
                        'prize_amount' => $ticket->prize_amount,
                        'awarded_at' => $ticket->awarded_at
                    ];
                });

            return $winners;
        } catch (\Exception $e) {
            Log::error('Failed to get lucky draw winners', [
                'draw_id' => $drawId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get lucky draw history
     */
    public function getLuckyDrawHistory($limit = 10)
    {
        try {
            $draws = LuckyDraw::where('end_date', '<', now())
                ->orderBy('end_date', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($draw) {
                    $winners = $draw->tickets()
                        ->where('is_winner', true)
                        ->count();

                    return [
                        'id' => $draw->id,
                        'title' => $draw->title,
                        'prize_pool' => $draw->prize_pool,
                        'start_date' => $draw->start_date,
                        'end_date' => $draw->end_date,
                        'total_tickets' => $draw->tickets()->count(),
                        'total_winners' => $winners
                    ];
                });

            return $draws;
        } catch (\Exception $e) {
            Log::error('Failed to get lucky draw history', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Execute a lucky draw
     *
     * @param LuckyDraw $luckyDraw
     * @return array
     * @throws \Exception
     */
    public function executeDraw(LuckyDraw $luckyDraw): array
    {
        try {
            DB::beginTransaction();

            // Get all valid tickets
            $tickets = $luckyDraw->tickets()
                ->where('status', 'active')
                ->get();

            if ($tickets->isEmpty()) {
                throw new \Exception('No valid tickets found for draw');
            }

            $winners = [];
            $prizeTiers = $luckyDraw->prize_tiers;

            foreach ($prizeTiers as $tier) {
                // Select winners for this tier
                $tierWinners = $this->selectWinners($tickets, $tier['count']);

                foreach ($tierWinners as $ticket) {
                    // Calculate winning amount
                    $winningAmount = $this->calculateWinningAmount($ticket, $tier['percentage']);

                    // Create winner record
                    $winner = LuckyDrawWinner::create([
                        'lucky_draw_id' => $luckyDraw->id,
                        'lucky_draw_ticket_id' => $ticket->id,
                        'user_id' => $ticket->user_id,
                        'prize_tier' => $tier['name'],
                        'winning_amount' => $winningAmount,
                        'created_by' => auth()->id()
                    ]);

                    // Update ticket status
                    $ticket->update(['status' => 'winner']);

                    // Credit winnings to user's wallet
                    $wallet = Wallet::where('user_id', $ticket->user_id)
                        ->where('type', $luckyDraw->wallet_type)
                        ->first();

                    if (!$wallet) {
                        throw new \Exception("User does not have a {$luckyDraw->wallet_type} wallet");
                    }

                    $this->walletOperationService->credit(
                        $ticket->user_id,
                        $wallet->id,
                        $winningAmount,
                        'lucky_draw_winnings',
                        [
                            'lucky_draw_id' => $luckyDraw->id,
                            'lucky_draw_ticket_id' => $ticket->id,
                            'prize_tier' => $tier['name'],
                            'associated_value' => $ticket->associated_value
                        ]
                    );

                    $winners[] = $winner;
                }
            }

            // Update lucky draw status
            $luckyDraw->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);

            DB::commit();
            return $winners;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to execute lucky draw', [
                'lucky_draw_id' => $luckyDraw->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Select winners for a prize tier
     *
     * @param \Illuminate\Support\Collection $tickets
     * @param int $count
     * @return array
     */
    protected function selectWinners($tickets, int $count): array
    {
        // Simple random selection
        return $tickets->random($count)->all();
    }

    /**
     * Calculate winning amount for a ticket
     *
     * @param LuckyDrawTicket $ticket
     * @param float $percentage
     * @return float
     */
    protected function calculateWinningAmount(LuckyDrawTicket $ticket, float $percentage): float
    {
        $rawAmount = $ticket->associated_value * ($percentage / 100);
        
        // Apply global maximum cap if configured
        $maxCap = config('lucky_draw.max_winning_amount');
        if ($maxCap && $rawAmount > $maxCap) {
            return $maxCap;
        }

        return $rawAmount;
    }

    /**
     * Get active lucky draws
     *
     * @return array
     */
    public function getActiveDraws(): array
    {
        return LuckyDraw::where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->get()
            ->toArray();
    }

    /**
     * Get user's lucky draw tickets
     *
     * @param User $user
     * @param array $filters
     * @return array
     */
    public function getUserTickets(User $user, array $filters = []): array
    {
        $query = LuckyDrawTicket::where('user_id', $user->id)
            ->with(['luckyDraw']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['lucky_draw_id'])) {
            $query->where('lucky_draw_id', $filters['lucky_draw_id']);
        }

        $tickets = $query->latest()->paginate($filters['per_page'] ?? 10);

        return [
            'tickets' => $tickets->items(),
            'pagination' => [
                'total' => $tickets->total(),
                'per_page' => $tickets->perPage(),
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage()
            ]
        ];
    }

    /**
     * Get lucky draw winners
     *
     * @param LuckyDraw $luckyDraw
     * @return array
     */
    public function getWinners(LuckyDraw $luckyDraw): array
    {
        return LuckyDrawWinner::where('lucky_draw_id', $luckyDraw->id)
            ->with(['user', 'ticket'])
            ->get()
            ->toArray();
    }
} 