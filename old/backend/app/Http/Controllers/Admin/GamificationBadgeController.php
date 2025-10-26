<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationBadge;
use App\Models\GamificationBadgeAward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GamificationBadgeController extends Controller
{
    public function index()
    {
        $badges = GamificationBadge::withCount('awards')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalBadges = GamificationBadge::count();
        $activeBadges = GamificationBadge::where('status', 'active')->count();
        $totalAwards = GamificationBadgeAward::count();
        $totalPoints = GamificationBadgeAward::sum('points_earned');

        $categoryDistribution = GamificationBadge::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->get();

        $categoryLabels = $categoryDistribution->pluck('category')->map(function($category) {
            return ucfirst($category);
        });
        $categoryData = $categoryDistribution->pluck('count');

        $recentAwards = GamificationBadgeAward::with(['user', 'badge'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('admin.gamification.badges.index', compact(
            'badges',
            'totalBadges',
            'activeBadges',
            'totalAwards',
            'totalPoints',
            'categoryLabels',
            'categoryData',
            'recentAwards'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:achievement,milestone,special,event,other',
            'points' => 'required|integer|min:0',
            'criteria' => 'required|string',
            'icon' => 'required|image|max:1024', // Max 1MB
            'status' => 'required|in:active,inactive',
        ]);

        // Handle icon upload
        if ($request->hasFile('icon')) {
            $path = $request->file('icon')->store('badges', 'public');
            $validated['icon_path'] = $path;
        }

        $badge = GamificationBadge::create($validated);

        return redirect()->route('admin.gamification.badges.index')
            ->with('success', 'Badge created successfully.');
    }

    public function show(GamificationBadge $badge)
    {
        $badge->load(['awards' => function($query) {
            $query->latest();
        }]);

        $badge->awards_count = $badge->awards->count();
        $badge->points_awarded = $badge->awards->sum('points_earned');
        $badge->last_awarded = $badge->awards->first()?->created_at;
        $badge->icon_url = $badge->getIconUrl();

        return response()->json($badge);
    }

    public function edit(GamificationBadge $badge)
    {
        $badge->icon_url = $badge->getIconUrl();
        return response()->json($badge);
    }

    public function update(Request $request, GamificationBadge $badge)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:achievement,milestone,special,event,other',
            'points' => 'required|integer|min:0',
            'criteria' => 'required|string',
            'icon' => 'nullable|image|max:1024', // Max 1MB
            'status' => 'required|in:active,inactive',
        ]);

        // Handle icon upload
        if ($request->hasFile('icon')) {
            // Delete old icon
            if ($badge->icon_path) {
                Storage::disk('public')->delete($badge->icon_path);
            }
            
            $path = $request->file('icon')->store('badges', 'public');
            $validated['icon_path'] = $path;
        }

        $badge->update($validated);

        return redirect()->route('admin.gamification.badges.index')
            ->with('success', 'Badge updated successfully.');
    }

    public function destroy(GamificationBadge $badge)
    {
        // Delete icon file
        if ($badge->icon_path) {
            Storage::disk('public')->delete($badge->icon_path);
        }

        // Delete all awards
        $badge->awards()->delete();
        
        // Delete the badge
        $badge->delete();

        return redirect()->route('admin.gamification.badges.index')
            ->with('success', 'Badge deleted successfully.');
    }
} 