<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\LuckyDraw;
use App\Models\LuckyDrawTicket;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class LuckyDrawController extends Controller
{
    protected $gamificationService;

    public function __construct(GamificationService $gamificationService)
    {
        $this->gamificationService = $gamificationService;
    }

    /**
     * Display a listing of lucky draws.
     */
    public function index(): View
    {
        $luckyDraws = LuckyDraw::withCount(['tickets', 'tickets as winners_count' => function ($query) {
            $query->where('is_winner', true);
        }])->get();

        return view('admin.gamification.lucky-draws.index', compact('luckyDraws'));
    }

    /**
     * Store a newly created lucky draw.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'points_required' => 'required|integer|min:1',
            'max_tickets' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date'
        ]);

        $luckyDraw = LuckyDraw::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Lucky draw created successfully',
            'data' => $luckyDraw
        ]);
    }

    /**
     * Update the specified lucky draw.
     */
    public function update(Request $request, LuckyDraw $luckyDraw): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'points_required' => 'required|integer|min:1',
            'max_tickets' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date'
        ]);

        $luckyDraw->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Lucky draw updated successfully',
            'data' => $luckyDraw
        ]);
    }

    /**
     * Remove the specified lucky draw.
     */
    public function destroy(LuckyDraw $luckyDraw): JsonResponse
    {
        // Delete all tickets
        LuckyDrawTicket::where('lucky_draw_id', $luckyDraw->id)->delete();
        
        // Delete the lucky draw
        $luckyDraw->delete();

        return response()->json([
            'success' => true,
            'message' => 'Lucky draw deleted successfully'
        ]);
    }

    /**
     * Draw winners for a lucky draw.
     */
    public function draw(LuckyDraw $luckyDraw): JsonResponse
    {
        if (!$luckyDraw->is_active || $luckyDraw->end_date > now()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot draw winners for an active lucky draw'
            ], 400);
        }

        $tickets = LuckyDrawTicket::where('lucky_draw_id', $luckyDraw->id)
            ->with('user')
            ->get();

        if ($tickets->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No tickets found for this lucky draw'
            ], 400);
        }

        // Select random winners
        $winners = $tickets->random(min(3, $tickets->count()));

        // Mark winners in the database
        DB::transaction(function () use ($winners, $luckyDraw) {
            foreach ($winners as $winner) {
                $winner->update(['is_winner' => true]);
                
                // Notify winner
                $this->gamificationService->notifyLuckyDrawWinner($winner->user, $luckyDraw);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Winners drawn successfully',
            'data' => [
                'winners' => $winners->map(function ($ticket) {
                    return [
                        'user' => $ticket->user->name,
                        'ticket_number' => $ticket->ticket_number
                    ];
                })
            ]
        ]);
    }

    /**
     * Notify a winner.
     */
    protected function notifyWinner(User $user, LuckyDraw $luckyDraw)
    {
        // TODO: Implement notification system
        // For now, just log the win
        \Log::info("User {$user->id} won lucky draw {$luckyDraw->id}");
    }
} 