<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationLevel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class GamificationLevelController extends Controller
{
    public function index()
    {
        $levels = GamificationLevel::orderBy('level')->get();
        $totalLevels = $levels->count();
        
        // Get active users (users with points)
        $activeUsers = User::whereHas('pointsTransactions')->count();
        
        // Calculate average level
        $averageLevel = User::whereHas('pointsTransactions')
            ->avg('level') ?? 0;
        
        // Get max level
        $maxLevel = $levels->max('level');
        
        // Get top users
        $topUsers = User::withSum('pointsTransactions', 'points')
            ->orderByDesc('points_transactions_sum_points')
            ->take(5)
            ->get();
        
        // Prepare distribution data for chart
        $distributionLabels = $levels->pluck('level')->toArray();
        $distributionData = [];
        
        foreach ($levels as $level) {
            $count = User::where('level', $level->level)->count();
            $distributionData[] = $count;
        }

        return view('admin.gamification.levels.index', compact(
            'levels',
            'totalLevels',
            'activeUsers',
            'averageLevel',
            'maxLevel',
            'topUsers',
            'distributionLabels',
            'distributionData'
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'level' => 'required|integer|min:1|unique:gamification_levels,level',
            'name' => 'required|string|max:255',
            'required_points' => 'required|integer|min:0',
            'benefits' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = [
            'level' => $request->level,
            'name' => $request->name,
            'required_points' => $request->required_points,
            'benefits' => $request->benefits,
            'status' => 'active',
        ];

        if ($request->hasFile('icon')) {
            $data['icon_path'] = $request->file('icon')->store('levels', 'public');
        }

        $level = GamificationLevel::create($data);

        return redirect()->route('admin.gamification.levels.index')
            ->with('success', 'Level created successfully.');
    }

    public function show(GamificationLevel $level)
    {
        $totalUsers = User::where('level', $level->level)->count();
        $percentage = $totalUsers > 0 ? round(($totalUsers / User::count()) * 100, 1) : 0;
        $lastUser = User::where('level', $level->level)
            ->latest('level_reached_at')
            ->first();

        return response()->json([
            'id' => $level->id,
            'level' => $level->level,
            'name' => $level->name,
            'required_points' => $level->required_points,
            'benefits' => $level->benefits,
            'icon_url' => $level->icon_path ? asset('storage/' . $level->icon_path) : null,
            'status' => $level->status,
            'total_users' => $totalUsers,
            'percentage' => $percentage,
            'last_user' => $lastUser ? [
                'name' => $lastUser->name,
                'reached_at' => $lastUser->level_reached_at,
            ] : null,
        ]);
    }

    public function edit(GamificationLevel $level)
    {
        return response()->json($level);
    }

    public function update(Request $request, GamificationLevel $level)
    {
        $validator = Validator::make($request->all(), [
            'level' => 'required|integer|min:1|unique:gamification_levels,level,' . $level->id,
            'name' => 'required|string|max:255',
            'required_points' => 'required|integer|min:0',
            'benefits' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|string|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = [
            'level' => $request->level,
            'name' => $request->name,
            'required_points' => $request->required_points,
            'benefits' => $request->benefits,
            'status' => $request->status,
        ];

        if ($request->hasFile('icon')) {
            // Delete old icon
            if ($level->icon_path) {
                Storage::disk('public')->delete($level->icon_path);
            }
            $data['icon_path'] = $request->file('icon')->store('levels', 'public');
        }

        $level->update($data);

        return redirect()->route('admin.gamification.levels.index')
            ->with('success', 'Level updated successfully.');
    }

    public function destroy(GamificationLevel $level)
    {
        // Delete level icon
        if ($level->icon_path) {
            Storage::disk('public')->delete($level->icon_path);
        }

        // Update users at this level to the previous level
        $previousLevel = GamificationLevel::where('level', '<', $level->level)
            ->orderByDesc('level')
            ->first();

        if ($previousLevel) {
            User::where('level', $level->level)
                ->update([
                    'level' => $previousLevel->level,
                    'level_reached_at' => now(),
                ]);
        }

        // Delete the level
        $level->delete();

        return redirect()->route('admin.gamification.levels.index')
            ->with('success', 'Level deleted successfully.');
    }
} 