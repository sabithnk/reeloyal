<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GamificationNotification;
use App\Models\GamificationBadge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationNotificationController extends Controller
{
    public function index()
    {
        $notifications = GamificationNotification::all();
        $totalNotifications = $notifications->count();
        $activeNotifications = $notifications->where('status', 'active')->count();
        $totalSent = $notifications->sum('sent_count');
        $totalRead = $notifications->sum('read_count');
        $recentNotifications = $notifications->sortByDesc('created_at')->take(5);
        $badges = GamificationBadge::all();

        // Prepare data for type distribution chart
        $typeData = $notifications->groupBy('type')
            ->map(function ($typeNotifications) {
                return $typeNotifications->count();
            });
        
        $typeLabels = $typeData->keys()->map(function ($type) {
            return ucfirst($type);
        })->toArray();
        
        $typeData = $typeData->values()->toArray();

        return view('admin.gamification.notifications.index', compact(
            'notifications',
            'totalNotifications',
            'activeNotifications',
            'totalSent',
            'totalRead',
            'recentNotifications',
            'badges',
            'typeLabels',
            'typeData'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|string|in:achievement,level_up,reward,task,points,badge,general',
            'trigger_type' => 'required|string|in:immediate,scheduled,event',
            'scheduled_at' => 'required_if:trigger_type,scheduled|nullable|date',
            'event_type' => 'required_if:trigger_type,event|nullable|string|in:points_earned,level_reached,badge_earned,task_completed,reward_redeemed',
            'target_audience' => 'required|string|in:all,level,points,badge',
            'target_level' => 'required_if:target_audience,level|nullable|integer|min:1',
            'target_points' => 'required_if:target_audience,points|nullable|integer|min:0',
            'target_badge' => 'required_if:target_audience,badge|nullable|exists:gamification_badges,id',
            'status' => 'required|string|in:active,inactive'
        ]);

        $notification = GamificationNotification::create($validated);

        // If immediate trigger, send notifications right away
        if ($notification->trigger_type === 'immediate') {
            $this->sendNotification($notification);
        }

        return redirect()->route('admin.gamification.notifications.index')
            ->with('success', 'Notification created successfully.');
    }

    public function show(GamificationNotification $notification)
    {
        $data = [
            'id' => $notification->id,
            'title' => $notification->title,
            'content' => $notification->content,
            'type' => $notification->type,
            'type_color' => $this->getTypeColor($notification->type),
            'status' => $notification->status,
            'trigger_type' => ucfirst($notification->trigger_type),
            'scheduled_at' => $notification->scheduled_at,
            'event_type' => $notification->event_type,
            'target_audience' => ucfirst($notification->target_audience),
            'target_level' => $notification->target_level,
            'target_points' => $notification->target_points,
            'target_badge' => $notification->target_badge ? GamificationBadge::find($notification->target_badge)->name : null,
            'sent_count' => $notification->sent_count,
            'read_count' => $notification->read_count,
            'read_rate' => $notification->sent_count > 0 ? round(($notification->read_count / $notification->sent_count) * 100, 1) : 0,
            'last_sent' => $notification->last_sent_at
        ];

        return response()->json($data);
    }

    public function edit(GamificationNotification $notification)
    {
        return response()->json($notification);
    }

    public function update(Request $request, GamificationNotification $notification)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|string|in:achievement,level_up,reward,task,points,badge,general',
            'trigger_type' => 'required|string|in:immediate,scheduled,event',
            'scheduled_at' => 'required_if:trigger_type,scheduled|nullable|date',
            'event_type' => 'required_if:trigger_type,event|nullable|string|in:points_earned,level_reached,badge_earned,task_completed,reward_redeemed',
            'target_audience' => 'required|string|in:all,level,points,badge',
            'target_level' => 'required_if:target_audience,level|nullable|integer|min:1',
            'target_points' => 'required_if:target_audience,points|nullable|integer|min:0',
            'target_badge' => 'required_if:target_audience,badge|nullable|exists:gamification_badges,id',
            'status' => 'required|string|in:active,inactive'
        ]);

        $notification->update($validated);

        // If immediate trigger and status is active, send notifications
        if ($notification->trigger_type === 'immediate' && $notification->status === 'active') {
            $this->sendNotification($notification);
        }

        return redirect()->route('admin.gamification.notifications.index')
            ->with('success', 'Notification updated successfully.');
    }

    public function destroy(GamificationNotification $notification)
    {
        $notification->delete();

        return redirect()->route('admin.gamification.notifications.index')
            ->with('success', 'Notification deleted successfully.');
    }

    protected function getTypeColor($type)
    {
        $colors = [
            'achievement' => 'success',
            'level_up' => 'primary',
            'reward' => 'warning',
            'task' => 'info',
            'points' => 'danger',
            'badge' => 'secondary',
            'general' => 'dark'
        ];

        return $colors[$type] ?? 'secondary';
    }

    protected function sendNotification($notification)
    {
        $query = DB::table('users');

        // Apply target audience filters
        switch ($notification->target_audience) {
            case 'level':
                $query->where('level', $notification->target_level);
                break;
            case 'points':
                $query->where('points', '>=', $notification->target_points);
                break;
            case 'badge':
                $query->whereHas('badges', function ($q) use ($notification) {
                    $q->where('gamification_badges.id', $notification->target_badge);
                });
                break;
        }

        // Get target users
        $users = $query->get();

        // Send notification to each user
        foreach ($users as $user) {
            // Here you would implement your actual notification sending logic
            // This could be through email, push notifications, in-app notifications, etc.
            
            // For now, we'll just increment the sent count
            $notification->increment('sent_count');
        }

        $notification->update(['last_sent_at' => now()]);
    }
} 