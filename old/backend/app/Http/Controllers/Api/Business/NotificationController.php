<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Services\NotificationPreferenceService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\NotificationPreferenceResource;
use App\Http\Requests\UpdateNotificationPreferenceRequest;

class NotificationController extends Controller
{
    protected $notificationPreferenceService;

    public function __construct(NotificationPreferenceService $notificationPreferenceService)
    {
        $this->notificationPreferenceService = $notificationPreferenceService;
    }

    /**
     * Get user's notification preferences
     */
    public function getPreferences(Request $request): JsonResponse
    {
        $preferences = $this->notificationPreferenceService->getPreferences($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => new NotificationPreferenceResource($preferences)
        ]);
    }

    /**
     * Update notification preferences
     */
    public function updatePreferences(UpdateNotificationPreferenceRequest $request): JsonResponse
    {
        $preferences = $this->notificationPreferenceService->updatePreferences(
            $request->user(),
            $request->validated()
        );
        
        return response()->json([
            'status' => 'success',
            'message' => 'Notification preferences updated successfully',
            'data' => new NotificationPreferenceResource($preferences)
        ]);
    }

    /**
     * Reset notification preferences to default
     */
    public function resetPreferences(Request $request): JsonResponse
    {
        $preferences = $this->notificationPreferenceService->resetToDefault($request->user());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Notification preferences reset to default',
            'data' => new NotificationPreferenceResource($preferences)
        ]);
    }

    /**
     * Get available notification types
     */
    public function getNotificationTypes(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'new_message' => 'New Message',
                'new_announcement' => 'New Announcement',
                'task_reminder' => 'Task Reminder',
                'event_reminder' => 'Event Reminder',
                'mention' => 'Mention',
                'reaction' => 'Reaction'
            ]
        ]);
    }

    /**
     * Get available notification channels
     */
    public function getNotificationChannels(Request $request): JsonResponse
    {
        $channels = $this->notificationPreferenceService->getNotificationChannels($request->user());
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'channels' => $channels,
                'available_channels' => [
                    'mail' => 'Email',
                    'database' => 'In-App',
                    'push' => 'Push Notification'
                ]
            ]
        ]);
    }

    /**
     * Check if user should receive a notification
     */
    public function checkNotification(Request $request): JsonResponse
    {
        $shouldNotify = $this->notificationPreferenceService->shouldNotify(
            $request->user(),
            $request->input('type')
        );
        
        return response()->json([
            'status' => 'success',
            'data' => [
                'should_notify' => $shouldNotify
            ]
        ]);
    }
} 