<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationLeaderboard;
use App\Models\GamificationLeaderboardEntry;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class GamificationLeaderboardController extends Controller
{
    public function index()
    {
        $activeLeaderboards = GamificationLeaderboard::withCount('entries')
            ->where('status', 'active')
            ->get();

        $totalLeaderboards = GamificationLeaderboard::count();
        $activeParticipants = GamificationLeaderboardEntry::distinct('user_id')->count();
        $averageParticipation = $this->calculateAverageParticipation();
        $rewardsDistributed = $this->getRewardsDistributed();

        return view('admin.gamification.leaderboard.index', compact(
            'activeLeaderboards',
            'totalLeaderboards',
            'activeParticipants',
            'averageParticipation',
            'rewardsDistributed'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:points,tasks,badges,referrals,custom',
            'period' => 'required|string|in:daily,weekly,monthly,all-time',
            'min_participants' => 'required|integer|min:1',
            'reward_ranks' => 'required|array',
            'reward_ranks.*' => 'required|integer|min:1',
            'reward_points' => 'required|array',
            'reward_points.*' => 'required|integer|min:0',
            'description' => 'nullable|string'
        ]);

        DB::transaction(function () use ($request) {
            $leaderboard = GamificationLeaderboard::create([
                'name' => $request->name,
                'type' => $request->type,
                'period' => $request->period,
                'min_participants' => $request->min_participants,
                'description' => $request->description,
                'status' => 'active'
            ]);

            // Create rewards
            foreach ($request->reward_ranks as $index => $rank) {
                $leaderboard->rewards()->create([
                    'rank' => $rank,
                    'points' => $request->reward_points[$index]
                ]);
            }
        });

        return redirect()->route('admin.gamification.leaderboard.index')
            ->with('success', 'Leaderboard created successfully');
    }

    public function show($id)
    {
        $leaderboard = GamificationLeaderboard::findOrFail($id);
        $entries = $this->getLeaderboardEntries($leaderboard);
        
        return response()->json([
            'entries' => $entries
        ]);
    }

    public function update(Request $request, $id)
    {
        $leaderboard = GamificationLeaderboard::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:points,tasks,badges,referrals,custom',
            'period' => 'required|string|in:daily,weekly,monthly,all-time',
            'min_participants' => 'required|integer|min:1',
            'reward_ranks' => 'required|array',
            'reward_ranks.*' => 'required|integer|min:1',
            'reward_points' => 'required|array',
            'reward_points.*' => 'required|integer|min:0',
            'description' => 'nullable|string'
        ]);

        DB::transaction(function () use ($request, $leaderboard) {
            $leaderboard->update([
                'name' => $request->name,
                'type' => $request->type,
                'period' => $request->period,
                'min_participants' => $request->min_participants,
                'description' => $request->description
            ]);

            // Update rewards
            $leaderboard->rewards()->delete();
            foreach ($request->reward_ranks as $index => $rank) {
                $leaderboard->rewards()->create([
                    'rank' => $rank,
                    'points' => $request->reward_points[$index]
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Leaderboard updated successfully'
        ]);
    }

    public function destroy($id)
    {
        $leaderboard = GamificationLeaderboard::findOrFail($id);
        
        DB::transaction(function () use ($leaderboard) {
            $leaderboard->entries()->delete();
            $leaderboard->rewards()->delete();
            $leaderboard->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Leaderboard deleted successfully'
        ]);
    }

    public function export($id)
    {
        $leaderboard = GamificationLeaderboard::findOrFail($id);
        $entries = $this->getLeaderboardEntries($leaderboard);
        
        $filename = "leaderboard-{$leaderboard->id}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($leaderboard, $entries) {
            $file = fopen('php://output', 'w');
            
            // Headers
            fputcsv($file, [
                'Rank',
                'User',
                'Email',
                'Score',
                'Change'
            ]);

            // Entries
            foreach ($entries as $index => $entry) {
                fputcsv($file, [
                    $index + 1,
                    $entry['user']['name'],
                    $entry['user']['email'],
                    $entry['score'],
                    $entry['change']
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getLeaderboardEntries($leaderboard)
    {
        $cacheKey = "leaderboard_{$leaderboard->id}_entries";
        
        return Cache::remember($cacheKey, 300, function () use ($leaderboard) {
            $query = User::query();
            
            // Apply period filter
            if ($leaderboard->period !== 'all-time') {
                $startDate = $this->getStartDate($leaderboard->period);
                $query->whereHas('gamificationPoints', function ($q) use ($startDate) {
                    $q->where('created_at', '>=', $startDate);
                });
            }

            // Get scores based on leaderboard type
            $scores = $this->getScores($query, $leaderboard->type);
            
            // Get previous scores for change calculation
            $previousScores = $this->getPreviousScores($leaderboard);
            
            // Format entries
            return $scores->map(function ($score) use ($previousScores) {
                $previousScore = $previousScores[$score->user_id] ?? 0;
                return [
                    'user' => [
                        'name' => $score->user->name,
                        'email' => $score->user->email,
                        'avatar' => $score->user->avatar_url
                    ],
                    'score' => $score->total_score,
                    'change' => $score->total_score - $previousScore
                ];
            })->sortByDesc('score')->values();
        });
    }

    private function getScores($query, $type)
    {
        switch ($type) {
            case 'points':
                return $query->withSum('gamificationPoints', 'points')
                    ->select('users.*', DB::raw('COALESCE(SUM(gamification_points.points), 0) as total_score'))
                    ->leftJoin('gamification_points', 'users.id', '=', 'gamification_points.user_id')
                    ->groupBy('users.id')
                    ->get();
            
            case 'tasks':
                return $query->withCount(['completedTasks' => function ($q) {
                    $q->where('status', 'completed');
                }])
                ->select('users.*', DB::raw('COUNT(gamification_tasks.id) as total_score'))
                ->leftJoin('gamification_tasks', 'users.id', '=', 'gamification_tasks.user_id')
                ->groupBy('users.id')
                ->get();
            
            case 'badges':
                return $query->withCount('badges')
                    ->select('users.*', DB::raw('COUNT(gamification_badges.id) as total_score'))
                    ->leftJoin('gamification_badges', 'users.id', '=', 'gamification_badges.user_id')
                    ->groupBy('users.id')
                    ->get();
            
            case 'referrals':
                return $query->withCount('referrals')
                    ->select('users.*', DB::raw('COUNT(referrals.id) as total_score'))
                    ->leftJoin('referrals', 'users.id', '=', 'referrals.referrer_id')
                    ->groupBy('users.id')
                    ->get();
            
            default:
                return collect();
        }
    }

    private function getPreviousScores($leaderboard)
    {
        $previousPeriod = $this->getPreviousPeriod($leaderboard->period);
        
        return Cache::remember("leaderboard_{$leaderboard->id}_previous_scores", 300, function () use ($leaderboard, $previousPeriod) {
            $query = User::query();
            
            if ($previousPeriod) {
                $query->whereHas('gamificationPoints', function ($q) use ($previousPeriod) {
                    $q->whereBetween('created_at', $previousPeriod);
                });
            }

            return $this->getScores($query, $leaderboard->type)
                ->pluck('total_score', 'user_id')
                ->toArray();
        });
    }

    private function getStartDate($period)
    {
        return match($period) {
            'daily' => Carbon::today(),
            'weekly' => Carbon::now()->startOfWeek(),
            'monthly' => Carbon::now()->startOfMonth(),
            default => null
        };
    }

    private function getPreviousPeriod($period)
    {
        return match($period) {
            'daily' => [
                Carbon::yesterday()->startOfDay(),
                Carbon::yesterday()->endOfDay()
            ],
            'weekly' => [
                Carbon::now()->subWeek()->startOfWeek(),
                Carbon::now()->subWeek()->endOfWeek()
            ],
            'monthly' => [
                Carbon::now()->subMonth()->startOfMonth(),
                Carbon::now()->subMonth()->endOfMonth()
            ],
            default => null
        };
    }

    private function calculateAverageParticipation()
    {
        $totalUsers = User::count();
        if ($totalUsers === 0) return 0;

        $participatingUsers = GamificationLeaderboardEntry::distinct('user_id')->count();
        return round(($participatingUsers / $totalUsers) * 100, 2);
    }

    private function getRewardsDistributed()
    {
        return GamificationLeaderboardEntry::where('rewarded', true)->count();
    }
} 