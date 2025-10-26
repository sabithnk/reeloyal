<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Services\GamificationService;
use App\Services\BadgeAwardingService;
use App\Services\LeaderboardService;
use App\Services\LuckyDrawService;
use Illuminate\Support\Facades\Log;

class HandleTransactionEvents
{
    protected $gamificationService;
    protected $badgeAwardingService;
    protected $leaderboardService;
    protected $luckyDrawService;

    public function __construct(
        GamificationService $gamificationService,
        BadgeAwardingService $badgeAwardingService,
        LeaderboardService $leaderboardService,
        LuckyDrawService $luckyDrawService
    ) {
        $this->gamificationService = $gamificationService;
        $this->badgeAwardingService = $badgeAwardingService;
        $this->leaderboardService = $leaderboardService;
        $this->luckyDrawService = $luckyDrawService;
    }

    /**
     * Handle transaction completion
     */
    public function handleTransactionCompleted(TransactionCompleted $event)
    {
        try {
            $transaction = $event->transaction;
            $user = $transaction->user;
            $business = $transaction->business;

            // Process business visit for verification task
            if ($business) {
                $this->gamificationService->processBusinessVisit(
                    $user,
                    $business,
                    $transaction->amount
                );
            }

            // Process transaction rewards
            $this->gamificationService->processTransactionRewards($transaction);

            // Check for transaction-related badges
            $this->badgeAwardingService->checkAndAwardBadges($user, 'transaction', [
                'amount' => $transaction->amount,
                'business_id' => $business ? $business->id : null,
                'transaction_id' => $transaction->id
            ]);

            // Generate lucky draw ticket if applicable
            if ($business && $transaction->amount >= $business->min_purchase_for_lucky_draw) {
                $this->luckyDrawService->generateLuckyDrawTicket(
                    $user,
                    'transaction',
                    $transaction->id,
                    $transaction->amount
                );
            }

            Log::info('Transaction gamification processed', [
                'transaction_id' => $transaction->id,
                'user_id' => $user->id,
                'amount' => $transaction->amount
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to handle transaction completion', [
                'transaction_id' => $event->transaction->id,
                'error' => $e->getMessage()
            ]);
        }
    }
} 