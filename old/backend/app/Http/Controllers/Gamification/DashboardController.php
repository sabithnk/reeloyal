<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Services\GamificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Display the user's gamification dashboard.
     */
    public function index(): View
    {
        $dashboardData = $this->gamificationService->getUserDashboard(auth()->user());

        return view('gamification.dashboard', [
            'completedTasks' => $dashboardData['completedTasks'],
            'totalPoints' => $dashboardData['totalPoints'],
            'badges' => $dashboardData['badges'],
            'activeTasks' => $dashboardData['activeTasks'],
            'luckyDraws' => $dashboardData['luckyDraws'],
        ]);
    }
} 