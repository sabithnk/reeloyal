<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class GamificationController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    public function index()
    {
        $dashboard = $this->gamificationService->getUserDashboard(auth()->user());
        return view('gamification.index', compact('dashboard'));
    }

    public function tasks()
    {
        $tasks = $this->gamificationService->getActiveTasks(auth()->user());
        return view('gamification.tasks', compact('tasks'));
    }

    public function badges()
    {
        $badges = Badge::where('is_active', true)->get();
        $userBadges = auth()->user()->badges;
        return view('gamification.badges', compact('badges', 'userBadges'));
    }

    public function luckyDraws()
    {
        $luckyDraws = $this->gamificationService->getActiveLuckyDraws(auth()->user());
        return view('gamification.lucky-draws', compact('luckyDraws'));
    }

    public function updateTaskProgress(Request $request, Task $task)
    {
        $request->validate([
            'progress' => 'required|integer|min:0'
        ]);

        $this->gamificationService->updateTaskProgress(
            auth()->user(),
            $task,
            $request->progress
        );

        return response()->json([
            'success' => true,
            'message' => 'Task progress updated successfully'
        ]);
    }

    public function purchaseTicket(Request $request, LuckyDraw $luckyDraw)
    {
        $this->gamificationService->purchaseLuckyDrawTicket(
            auth()->user(),
            $luckyDraw
        );

        return response()->json([
            'success' => true,
            'message' => 'Ticket purchased successfully'
        ]);
    }

    /**
     * Get user's gamification dashboard.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $dashboardData = $this->gamificationService->getUserDashboard($user);

        return response()->json($dashboardData);
    }

    /**
     * Get all active tasks.
     */
    public function tasks(Request $request): JsonResponse
    {
        $user = $request->user();
        $tasks = $this->gamificationService->getActiveTasks($user);

        return response()->json($tasks);
    }

    /**
     * Get user's badges.
     */
    public function badges(Request $request): JsonResponse
    {
        $user = $request->user();
        $badges = $this->gamificationService->getUserBadges($user);

        return response()->json($badges);
    }

    /**
     * Get active lucky draws.
     */
    public function luckyDraws(Request $request): JsonResponse
    {
        $luckyDraws = LuckyDraw::where('status', 'active')
            ->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->get();

        return response()->json($luckyDraws);
    }

    /**
     * Purchase lucky draw tickets.
     */
    public function purchaseTickets(Request $request, LuckyDraw $luckyDraw): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        $tickets = $this->gamificationService->purchaseLuckyDrawTickets($user, $luckyDraw->id, $request->quantity);

        return response()->json([
            'message' => 'Tickets purchased successfully',
            'tickets' => $tickets,
        ]);
    }

    /**
     * Get user's lucky draw tickets.
     */
    public function myTickets(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = $user->luckyDrawTickets()
            ->with('luckyDraw')
            ->latest()
            ->get();

        $winningTickets = $tickets->where('is_winner', true);

        return response()->json([
            'tickets' => $tickets,
            'winning_tickets' => $winningTickets,
        ]);
    }

    /**
     * Draw winners for a lucky draw (admin only).
     */
    public function drawWinners(LuckyDraw $luckyDraw): JsonResponse
    {
        if (!$luckyDraw->isActive()) {
            return response()->json([
                'message' => 'Lucky draw is not active',
            ], 400);
        }

        $winners = $luckyDraw->drawWinners();

        return response()->json([
            'message' => 'Winners drawn successfully',
            'winners' => $winners,
        ]);
    }
} 