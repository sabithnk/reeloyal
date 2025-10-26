<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\GamificationService;
use App\Services\UserVerificationService;
use App\Services\BadgeAwardingService;
use App\Services\LeaderboardService;
use App\Services\LuckyDrawService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GamificationController extends Controller
{
    protected $gamificationService;
    protected $userVerificationService;
    protected $badgeAwardingService;
    protected $leaderboardService;
    protected $luckyDrawService;

    public function __construct(
        GamificationService $gamificationService,
        UserVerificationService $userVerificationService,
        BadgeAwardingService $badgeAwardingService,
        LeaderboardService $leaderboardService,
        LuckyDrawService $luckyDrawService
    ) {
        $this->gamificationService = $gamificationService;
        $this->userVerificationService = $userVerificationService;
        $this->badgeAwardingService = $badgeAwardingService;
        $this->leaderboardService = $leaderboardService;
        $this->luckyDrawService = $luckyDrawService;
    }

    /**
     * Get user's verification progress
     */
    public function getVerificationProgress()
    {
        try {
            $user = Auth::user();
            $progress = $this->userVerificationService->getUserVerificationProgress($user);

            return response()->json([
                'status' => 'success',
                'data' => $progress
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get verification progress'
            ], 500);
        }
    }

    /**
     * Get user's badges
     */
    public function getBadges()
    {
        try {
            $user = Auth::user();
            $badges = $this->badgeAwardingService->getUserBadges($user);

            return response()->json([
                'status' => 'success',
                'data' => $badges
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get badges'
            ], 500);
        }
    }

    /**
     * Get current leaderboard
     */
    public function getLeaderboard(Request $request)
    {
        try {
            $type = $request->get('type', 'points');
            $leaderboard = $this->leaderboardService->getCurrentLeaderboard($type);

            return response()->json([
                'status' => 'success',
                'data' => $leaderboard
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get leaderboard'
            ], 500);
        }
    }

    /**
     * Get user's leaderboard position
     */
    public function getLeaderboardPosition(Request $request)
    {
        try {
            $user = Auth::user();
            $type = $request->get('type', 'points');
            $position = $this->leaderboardService->getUserLeaderboardPosition($user, $type);

            return response()->json([
                'status' => 'success',
                'data' => $position
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get leaderboard position'
            ], 500);
        }
    }

    /**
     * Get active lucky draws
     */
    public function getActiveLuckyDraws()
    {
        try {
            $draws = $this->luckyDrawService->getActiveLuckyDraws();

            return response()->json([
                'status' => 'success',
                'data' => $draws
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get active lucky draws'
            ], 500);
        }
    }

    /**
     * Get user's lucky draw tickets
     */
    public function getLuckyDrawTickets()
    {
        try {
            $user = Auth::user();
            $tickets = $this->luckyDrawService->getUserLuckyDrawTickets($user);

            return response()->json([
                'status' => 'success',
                'data' => $tickets
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get lucky draw tickets'
            ], 500);
        }
    }

    /**
     * Get lucky draw winners
     */
    public function getLuckyDrawWinners($drawId)
    {
        try {
            $winners = $this->luckyDrawService->getLuckyDrawWinners($drawId);

            return response()->json([
                'status' => 'success',
                'data' => $winners
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get lucky draw winners'
            ], 500);
        }
    }

    /**
     * Get lucky draw history
     */
    public function getLuckyDrawHistory(Request $request)
    {
        try {
            $limit = $request->get('limit', 10);
            $history = $this->luckyDrawService->getLuckyDrawHistory($limit);

            return response()->json([
                'status' => 'success',
                'data' => $history
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get lucky draw history'
            ], 500);
        }
    }

    /**
     * Get user's gamification stats
     */
    public function getStats()
    {
        try {
            $user = Auth::user();
            
            $stats = [
                'verification_progress' => $this->userVerificationService->getUserVerificationProgress($user),
                'badges' => $this->badgeAwardingService->getUserBadges($user),
                'leaderboard_position' => $this->leaderboardService->getUserLeaderboardPosition($user),
                'lucky_draw_tickets' => $this->luckyDrawService->getUserLuckyDrawTickets($user)
            ];

            return response()->json([
                'status' => 'success',
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get gamification stats'
            ], 500);
        }
    }
} 