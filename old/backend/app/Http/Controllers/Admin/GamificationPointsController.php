<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationPointsRule;
use App\Models\GamificationPointsTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GamificationPointsController extends Controller
{
    public function index()
    {
        $rules = GamificationPointsRule::all();
        $totalRules = $rules->count();
        
        // Calculate total points awarded
        $totalPoints = GamificationPointsTransaction::sum('points');
        
        // Get active users (users with points)
        $activeUsers = User::whereHas('pointsTransactions')->count();
        
        // Calculate average points per user
        $averagePoints = $activeUsers > 0 ? round($totalPoints / $activeUsers) : 0;
        
        // Get top earners
        $topEarners = User::withSum('pointsTransactions', 'points')
            ->orderByDesc('points_transactions_sum_points')
            ->take(5)
            ->get();
        
        // Prepare distribution data for chart
        $distributionLabels = ['0-100', '101-500', '501-1000', '1001-5000', '5000+'];
        $distributionData = [];
        
        foreach ($distributionLabels as $range) {
            $count = User::whereHas('pointsTransactions', function ($query) use ($range) {
                $query->selectRaw('SUM(points) as total')
                    ->havingRaw('total BETWEEN ? AND ?', $this->getRangeValues($range));
            })->count();
            
            $distributionData[] = $count;
        }

        return view('admin.gamification.points.index', compact(
            'rules',
            'totalRules',
            'totalPoints',
            'activeUsers',
            'averagePoints',
            'topEarners',
            'distributionLabels',
            'distributionData'
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|string|max:255',
            'points' => 'required|integer|min:0',
            'type' => 'required|string|in:fixed,percentage,multiplier',
            'description' => 'nullable|string',
            'conditions' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $rule = GamificationPointsRule::create([
            'action' => $request->action,
            'points' => $request->points,
            'type' => $request->type,
            'description' => $request->description,
            'conditions' => $request->conditions ? json_decode($request->conditions) : null,
            'status' => 'active',
        ]);

        return redirect()->route('admin.gamification.points.index')
            ->with('success', 'Points rule created successfully.');
    }

    public function show(GamificationPointsRule $rule)
    {
        $totalTriggered = $rule->transactions()->count();
        $totalAwarded = $rule->transactions()->sum('points');
        $lastTriggered = $rule->transactions()->latest()->first()?->created_at;

        return response()->json([
            'id' => $rule->id,
            'action' => $rule->action,
            'points' => $rule->points,
            'type' => $rule->type,
            'description' => $rule->description,
            'conditions' => $rule->conditions,
            'status' => $rule->status,
            'created_at' => $rule->created_at,
            'total_triggered' => $totalTriggered,
            'total_awarded' => $totalAwarded,
            'last_triggered' => $lastTriggered,
        ]);
    }

    public function edit(GamificationPointsRule $rule)
    {
        return response()->json($rule);
    }

    public function update(Request $request, GamificationPointsRule $rule)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|string|max:255',
            'points' => 'required|integer|min:0',
            'type' => 'required|string|in:fixed,percentage,multiplier',
            'description' => 'nullable|string',
            'conditions' => 'nullable|json',
            'status' => 'required|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $rule->update([
            'action' => $request->action,
            'points' => $request->points,
            'type' => $request->type,
            'description' => $request->description,
            'conditions' => $request->conditions ? json_decode($request->conditions) : null,
            'status' => $request->status,
        ]);

        return redirect()->route('admin.gamification.points.index')
            ->with('success', 'Points rule updated successfully.');
    }

    public function destroy(GamificationPointsRule $rule)
    {
        // Delete associated transactions
        $rule->transactions()->delete();
        
        // Delete the rule
        $rule->delete();

        return redirect()->route('admin.gamification.points.index')
            ->with('success', 'Points rule deleted successfully.');
    }

    private function getRangeValues($range)
    {
        switch ($range) {
            case '0-100':
                return [0, 100];
            case '101-500':
                return [101, 500];
            case '501-1000':
                return [501, 1000];
            case '1001-5000':
                return [1001, 5000];
            case '5000+':
                return [5000, PHP_INT_MAX];
            default:
                return [0, 0];
        }
    }
} 