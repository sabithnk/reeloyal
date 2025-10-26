<?php

namespace App\Http\Controllers\Api\Admin;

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
     * Get task configuration
     */
    public function getTaskConfiguration()
    {
        try {
            $config = $this->userVerificationService->getTaskConfiguration();

            return response()->json([
                'status' => 'success',
                'data' => $config
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get task configuration'
            ], 500);
        }
    }

    /**
     * Update task configuration
     */
    public function updateTaskConfiguration(Request $request, $taskId)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
                'description' => 'required|string',
                'points' => 'required|integer|min:0',
                'is_active' => 'boolean'
            ]);

            $task = $this->userVerificationService->updateTaskConfiguration($taskId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $task
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update task configuration'
            ], 500);
        }
    }

    /**
     * Create new task
     */
    public function createTask(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
                'description' => 'required|string',
                'points' => 'required|integer|min:0',
                'is_active' => 'boolean'
            ]);

            $task = $this->userVerificationService->createTask($data);

            return response()->json([
                'status' => 'success',
                'data' => $task
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create task'
            ], 500);
        }
    }

    /**
     * Deactivate task
     */
    public function deactivateTask($taskId)
    {
        try {
            $task = $this->userVerificationService->deactivateTask($taskId);

            return response()->json([
                'status' => 'success',
                'data' => $task
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to deactivate task'
            ], 500);
        }
    }

    /**
     * Get badge configuration
     */
    public function getBadgeConfiguration()
    {
        try {
            $config = $this->badgeAwardingService->getBadgeConfiguration();

            return response()->json([
                'status' => 'success',
                'data' => $config
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get badge configuration'
            ], 500);
        }
    }

    /**
     * Create new badge
     */
    public function createBadge(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
                'description' => 'required|string',
                'image_url' => 'required|url',
                'type' => 'required|string',
                'criteria' => 'required|array',
                'tier' => 'required|integer|min:1',
                'next_tier_badge_id' => 'nullable|exists:badges,id',
                'order' => 'required|integer|min:0'
            ]);

            $badge = $this->badgeAwardingService->createBadge($data);

            return response()->json([
                'status' => 'success',
                'data' => $badge
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create badge'
            ], 500);
        }
    }

    /**
     * Update badge configuration
     */
    public function updateBadgeConfiguration(Request $request, $badgeId)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string',
                'description' => 'required|string',
                'image_url' => 'required|url',
                'type' => 'required|string',
                'criteria' => 'required|array',
                'tier' => 'required|integer|min:1',
                'next_tier_badge_id' => 'nullable|exists:badges,id',
                'order' => 'required|integer|min:0'
            ]);

            $badge = $this->badgeAwardingService->updateBadgeConfiguration($badgeId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $badge
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update badge configuration'
            ], 500);
        }
    }

    /**
     * Deactivate badge
     */
    public function deactivateBadge($badgeId)
    {
        try {
            $badge = $this->badgeAwardingService->deactivateBadge($badgeId);

            return response()->json([
                'status' => 'success',
                'data' => $badge
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to deactivate badge'
            ], 500);
        }
    }

    /**
     * Manually award badge
     */
    public function manuallyAwardBadge(Request $request)
    {
        try {
            $data = $request->validate([
                'user_id' => 'required|exists:users,id',
                'badge_id' => 'required|exists:badges,id',
                'justification' => 'required|string'
            ]);

            $userBadge = $this->badgeAwardingService->manuallyAwardBadge(
                $data['user_id'],
                $data['badge_id'],
                $data['justification']
            );

            return response()->json([
                'status' => 'success',
                'data' => $userBadge
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to award badge'
            ], 500);
        }
    }

    /**
     * Revoke badge
     */
    public function revokeBadge(Request $request)
    {
        try {
            $data = $request->validate([
                'user_id' => 'required|exists:users,id',
                'badge_id' => 'required|exists:badges,id',
                'justification' => 'required|string'
            ]);

            $this->badgeAwardingService->revokeBadge(
                $data['user_id'],
                $data['badge_id'],
                $data['justification']
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Badge revoked successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to revoke badge'
            ], 500);
        }
    }

    /**
     * Create new leaderboard
     */
    public function createLeaderboard(Request $request)
    {
        try {
            $data = $request->validate([
                'type' => 'required|string',
                'title' => 'required|string',
                'description' => 'required|string',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date'
            ]);

            $leaderboard = $this->leaderboardService->createLeaderboard($data);

            return response()->json([
                'status' => 'success',
                'data' => $leaderboard
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create leaderboard'
            ], 500);
        }
    }

    /**
     * Update leaderboard configuration
     */
    public function updateLeaderboardConfiguration(Request $request, $leaderboardId)
    {
        try {
            $data = $request->validate([
                'type' => 'required|string',
                'title' => 'required|string',
                'description' => 'required|string',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date'
            ]);

            $leaderboard = $this->leaderboardService->updateLeaderboardConfiguration($leaderboardId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $leaderboard
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update leaderboard configuration'
            ], 500);
        }
    }

    /**
     * Deactivate leaderboard
     */
    public function deactivateLeaderboard($leaderboardId)
    {
        try {
            $leaderboard = $this->leaderboardService->deactivateLeaderboard($leaderboardId);

            return response()->json([
                'status' => 'success',
                'data' => $leaderboard
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to deactivate leaderboard'
            ], 500);
        }
    }

    /**
     * Create new lucky draw
     */
    public function createLuckyDraw(Request $request)
    {
        try {
            $data = $request->validate([
                'title' => 'required|string',
                'description' => 'required|string',
                'prize_pool' => 'required|numeric|min:0',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
                'ticket_price' => 'required|numeric|min:0',
                'min_purchase_value' => 'required|numeric|min:0',
                'max_tickets_per_user' => 'required|integer|min:1',
                'max_tickets' => 'required|integer|min:1'
            ]);

            $draw = $this->luckyDrawService->createLuckyDraw($data);

            return response()->json([
                'status' => 'success',
                'data' => $draw
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create lucky draw'
            ], 500);
        }
    }

    /**
     * Update lucky draw configuration
     */
    public function updateLuckyDrawConfiguration(Request $request, $drawId)
    {
        try {
            $data = $request->validate([
                'title' => 'required|string',
                'description' => 'required|string',
                'prize_pool' => 'required|numeric|min:0',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
                'ticket_price' => 'required|numeric|min:0',
                'min_purchase_value' => 'required|numeric|min:0',
                'max_tickets_per_user' => 'required|integer|min:1',
                'max_tickets' => 'required|integer|min:1'
            ]);

            $draw = $this->luckyDrawService->updateLuckyDrawConfiguration($drawId, $data);

            return response()->json([
                'status' => 'success',
                'data' => $draw
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update lucky draw configuration'
            ], 500);
        }
    }

    /**
     * Deactivate lucky draw
     */
    public function deactivateLuckyDraw($drawId)
    {
        try {
            $draw = $this->luckyDrawService->deactivateLuckyDraw($drawId);

            return response()->json([
                'status' => 'success',
                'data' => $draw
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to deactivate lucky draw'
            ], 500);
        }
    }

    /**
     * Execute lucky draw
     */
    public function executeLuckyDraw($drawId)
    {
        try {
            $draw = $this->luckyDrawService->executeLuckyDraw($drawId);

            return response()->json([
                'status' => 'success',
                'data' => $draw
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to execute lucky draw'
            ], 500);
        }
    }
} 