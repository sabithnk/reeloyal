<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationLuckyDraw;
use App\Models\GamificationLuckyDrawParticipant;
use App\Models\GamificationLuckyDrawWinner;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GamificationLuckyDrawController extends Controller
{
    public function index()
    {
        $draws = GamificationLuckyDraw::withCount(['participants', 'winners'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalDraws = GamificationLuckyDraw::count();
        $activeDraws = GamificationLuckyDraw::where('status', 'active')->count();
        $totalParticipants = GamificationLuckyDrawParticipant::count();
        $totalWinners = GamificationLuckyDrawWinner::count();

        $typeDistribution = GamificationLuckyDraw::select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->get();

        $typeLabels = $typeDistribution->pluck('type')->map(function($type) {
            return ucfirst($type);
        });
        $typeData = $typeDistribution->pluck('count');

        $recentWinners = GamificationLuckyDrawWinner::with(['user', 'draw'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('admin.gamification.lucky-draws.index', compact(
            'draws',
            'totalDraws',
            'activeDraws',
            'totalParticipants',
            'totalWinners',
            'typeLabels',
            'typeData',
            'recentWinners'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:daily,weekly,monthly,special',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'entry_cost' => 'required|integer|min:0',
            'max_participants' => 'nullable|integer|min:0',
            'number_of_winners' => 'required|integer|min:1',
            'prize_description' => 'required|string',
        ]);

        $draw = GamificationLuckyDraw::create($validated);

        return redirect()->route('admin.gamification.lucky-draws.index')
            ->with('success', 'Lucky draw created successfully.');
    }

    public function show(GamificationLuckyDraw $luckyDraw)
    {
        $luckyDraw->load(['winners' => function($query) {
            $query->with('user')->latest();
        }]);

        $luckyDraw->participants_count = $luckyDraw->participants()->count();
        $luckyDraw->winners_count = $luckyDraw->winners()->count();

        return response()->json($luckyDraw);
    }

    public function edit(GamificationLuckyDraw $luckyDraw)
    {
        return response()->json($luckyDraw);
    }

    public function update(Request $request, GamificationLuckyDraw $luckyDraw)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:daily,weekly,monthly,special',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'entry_cost' => 'required|integer|min:0',
            'max_participants' => 'nullable|integer|min:0',
            'number_of_winners' => 'required|integer|min:1',
            'prize_description' => 'required|string',
            'status' => 'required|in:active,inactive',
        ]);

        $luckyDraw->update($validated);

        return redirect()->route('admin.gamification.lucky-draws.index')
            ->with('success', 'Lucky draw updated successfully.');
    }

    public function destroy(GamificationLuckyDraw $luckyDraw)
    {
        // Delete all participants and winners
        $luckyDraw->participants()->delete();
        $luckyDraw->winners()->delete();
        
        // Delete the draw
        $luckyDraw->delete();

        return redirect()->route('admin.gamification.lucky-draws.index')
            ->with('success', 'Lucky draw deleted successfully.');
    }

    public function selectWinners(GamificationLuckyDraw $luckyDraw)
    {
        if ($luckyDraw->status !== 'active') {
            return response()->json(['error' => 'Draw is not active'], 400);
        }

        if ($luckyDraw->winners()->exists()) {
            return response()->json(['error' => 'Winners have already been selected'], 400);
        }

        $participants = $luckyDraw->participants()
            ->with('user')
            ->get();

        if ($participants->isEmpty()) {
            return response()->json(['error' => 'No participants found'], 400);
        }

        $numberOfWinners = min($luckyDraw->number_of_winners, $participants->count());
        $winners = $participants->random($numberOfWinners);

        DB::transaction(function() use ($luckyDraw, $winners) {
            foreach ($winners as $winner) {
                $luckyDraw->winners()->create([
                    'user_id' => $winner->user_id,
                    'prize_description' => $luckyDraw->prize_description,
                ]);

                // Award points to winner
                $winner->user->increment('total_points', $luckyDraw->entry_cost * 2); // Double the entry cost as prize
            }

            $luckyDraw->update(['status' => 'completed']);
        });

        return response()->json(['message' => 'Winners selected successfully']);
    }
} 