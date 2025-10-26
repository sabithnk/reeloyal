<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\UserBadge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BadgeController extends Controller
{
    /**
     * Display a listing of badges
     */
    public function index()
    {
        $badges = Badge::withCount('users')->get();
        return view('admin.gamification.badges.index', compact('badges'));
    }

    /**
     * Store a newly created badge
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'criteria' => 'required|in:task_completions,points_earned,lucky_draw_wins,referrals',
            'threshold' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Handle image upload
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->storeAs('public/badges', $imageName);
                $request->merge(['image_path' => 'badges/' . $imageName]);
            }

            $badge = Badge::create($request->all());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge created successfully',
                'badge' => $badge
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create badge',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified badge
     */
    public function update(Request $request, Badge $badge)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'criteria' => 'required|in:task_completions,points_earned,lucky_draw_wins,referrals',
            'threshold' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Handle image upload
            if ($request->hasFile('image')) {
                // Delete old image
                if ($badge->image_path) {
                    Storage::delete('public/' . $badge->image_path);
                }

                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->storeAs('public/badges', $imageName);
                $request->merge(['image_path' => 'badges/' . $imageName]);
            }

            $badge->update($request->all());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge updated successfully',
                'badge' => $badge
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update badge',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified badge
     */
    public function destroy(Badge $badge)
    {
        try {
            DB::beginTransaction();

            // Delete badge image
            if ($badge->image_path) {
                Storage::delete('public/' . $badge->image_path);
            }

            // Delete associated user badges
            UserBadge::where('badge_id', $badge->id)->delete();

            // Delete the badge
            $badge->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge deleted successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete badge',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Revoke a badge from a user
     */
    public function revokeBadge(Request $request, Badge $badge)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            UserBadge::where('badge_id', $badge->id)
                ->where('user_id', $request->user_id)
                ->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Badge revoked successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to revoke badge',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 