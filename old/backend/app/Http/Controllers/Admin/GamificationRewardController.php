<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationReward;
use App\Models\GamificationRewardRedemption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class GamificationRewardController extends Controller
{
    public function index()
    {
        $rewards = GamificationReward::all();
        $totalRewards = $rewards->count();
        $activeRewards = $rewards->where('status', 'active')->count();
        $totalRedeemed = GamificationRewardRedemption::count();
        $totalPointsSpent = GamificationRewardRedemption::sum('points_spent');
        $recentRedemptions = GamificationRewardRedemption::with(['user', 'reward'])
            ->latest()
            ->take(5)
            ->get();

        // Prepare data for category distribution chart
        $categoryData = $rewards->groupBy('category')
            ->map(function ($categoryRewards) {
                return $categoryRewards->count();
            });
        
        $categoryLabels = $categoryData->keys()->map(function ($category) {
            return ucfirst($category);
        })->toArray();
        
        $categoryData = $categoryData->values()->toArray();

        return view('admin.gamification.rewards.index', compact(
            'rewards',
            'totalRewards',
            'activeRewards',
            'totalRedeemed',
            'totalPointsSpent',
            'recentRedemptions',
            'categoryLabels',
            'categoryData'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:discount,product,service,voucher,other',
            'points_required' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after:valid_from',
            'is_unlimited' => 'boolean',
            'stock_total' => 'required_if:is_unlimited,false|integer|min:0',
            'redemption_limit' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive'
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('rewards', 'public');
            $validated['image_path'] = $path;
        }

        $validated['is_unlimited'] = $request->boolean('is_unlimited');
        if ($validated['is_unlimited']) {
            $validated['stock_total'] = null;
            $validated['stock_available'] = null;
        } else {
            $validated['stock_available'] = $validated['stock_total'];
        }

        GamificationReward::create($validated);

        return redirect()->route('admin.gamification.rewards.index')
            ->with('success', 'Reward created successfully.');
    }

    public function show(GamificationReward $reward)
    {
        $data = [
            'id' => $reward->id,
            'name' => $reward->name,
            'category' => ucfirst($reward->category),
            'points_required' => number_format($reward->points_required),
            'status' => ucfirst($reward->status),
            'description' => $reward->description,
            'valid_from' => $reward->valid_from,
            'valid_until' => $reward->valid_until,
            'is_unlimited' => $reward->is_unlimited,
            'stock_total' => $reward->stock_total,
            'stock_available' => $reward->stock_available,
            'redemption_limit' => $reward->redemption_limit,
            'image_url' => $reward->image_url,
            'total_redeemed' => $reward->redemptions()->count(),
            'points_spent' => number_format($reward->redemptions()->sum('points_spent')),
            'last_redeemed' => $reward->redemptions()->latest()->first()?->created_at
        ];

        return response()->json($data);
    }

    public function edit(GamificationReward $reward)
    {
        return response()->json($reward);
    }

    public function update(Request $request, GamificationReward $reward)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|in:discount,product,service,voucher,other',
            'points_required' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after:valid_from',
            'is_unlimited' => 'boolean',
            'stock_total' => 'required_if:is_unlimited,false|integer|min:0',
            'redemption_limit' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive'
        ]);

        if ($request->hasFile('image')) {
            // Delete old image
            if ($reward->image_path) {
                Storage::disk('public')->delete($reward->image_path);
            }
            $path = $request->file('image')->store('rewards', 'public');
            $validated['image_path'] = $path;
        }

        $validated['is_unlimited'] = $request->boolean('is_unlimited');
        if ($validated['is_unlimited']) {
            $validated['stock_total'] = null;
            $validated['stock_available'] = null;
        } else {
            // If changing from unlimited to limited, set available stock
            if ($reward->is_unlimited) {
                $validated['stock_available'] = $validated['stock_total'];
            }
        }

        $reward->update($validated);

        return redirect()->route('admin.gamification.rewards.index')
            ->with('success', 'Reward updated successfully.');
    }

    public function destroy(GamificationReward $reward)
    {
        // Delete image if exists
        if ($reward->image_path) {
            Storage::disk('public')->delete($reward->image_path);
        }

        $reward->delete();

        return redirect()->route('admin.gamification.rewards.index')
            ->with('success', 'Reward deleted successfully.');
    }
} 