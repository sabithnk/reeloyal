<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Models\LuckyDraw;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LuckyDrawController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Display a listing of active lucky draws.
     */
    public function index(): View
    {
        $luckyDraws = $this->gamificationService->getActiveLuckyDraws(auth()->user());

        return view('gamification.lucky-draws.index', [
            'luckyDraws' => $luckyDraws
        ]);
    }

    /**
     * Purchase a ticket for a lucky draw.
     */
    public function purchaseTicket(Request $request, LuckyDraw $luckyDraw): JsonResponse
    {
        try {
            $ticket = $this->gamificationService->purchaseLuckyDrawTicket(
                auth()->user(),
                $luckyDraw
            );

            return response()->json([
                'success' => true,
                'message' => 'Ticket purchased successfully',
                'data' => [
                    'ticket_number' => $ticket->ticket_number,
                    'purchased_at' => $ticket->created_at
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
} 