<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Services\GamificationService;
use Illuminate\View\View;

class BadgeController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Display a listing of the user's badges.
     */
    public function index(): View
    {
        $user = auth()->user();
        $badges = $user->badges()->with('badge')->get();

        return view('gamification.badges.index', [
            'badges' => $badges
        ]);
    }
} 