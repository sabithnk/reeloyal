<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $notifications = $request->user()->notifications()
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                NotificationResource::collection($notifications),
                'Notifications retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notifications: ' . $e->getMessage());
        }
    }

    public function unread(Request $request)
    {
        try {
            $notifications = $request->user()->unreadNotifications()
                ->latest()
                ->paginate(20);

            return $this->sendPaginatedResponse(
                NotificationResource::collection($notifications),
                'Unread notifications retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving unread notifications: ' . $e->getMessage());
        }
    }

    public function show(Notification $notification)
    {
        try {
            $this->authorize('view', $notification);

            // Mark as read if not already read
            if (!$notification->read_at) {
                $notification->markAsRead();
            }

            return $this->sendResponse(
                new NotificationResource($notification),
                'Notification retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notification: ' . $e->getMessage());
        }
    }

    public function markAsRead(Notification $notification)
    {
        try {
            $this->authorize('update', $notification);

            $notification->markAsRead();

            return $this->sendResponse(
                new NotificationResource($notification),
                'Notification marked as read successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking notification as read: ' . $e->getMessage());
        }
    }

    public function markAllAsRead(Request $request)
    {
        try {
            $request->user()->unreadNotifications->markAsRead();

            return $this->sendResponse(
                null,
                'All notifications marked as read successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking all notifications as read: ' . $e->getMessage());
        }
    }

    public function destroy(Notification $notification)
    {
        try {
            $this->authorize('delete', $notification);

            $notification->delete();

            return $this->sendResponse(
                null,
                'Notification deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting notification: ' . $e->getMessage());
        }
    }

    public function clearAll(Request $request)
    {
        try {
            $request->user()->notifications()->delete();

            return $this->sendResponse(
                null,
                'All notifications cleared successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error clearing notifications: ' . $e->getMessage());
        }
    }

    public function getUnreadCount(Request $request)
    {
        try {
            $count = $request->user()->unreadNotifications()->count();

            return $this->sendResponse(
                ['count' => $count],
                'Unread notifications count retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving unread notifications count: ' . $e->getMessage());
        }
    }

    public function updatePreferences(Request $request)
    {
        try {
            $request->validate([
                'preferences' => 'required|array',
                'preferences.order_updates' => 'required|boolean',
                'preferences.promotions' => 'required|boolean',
                'preferences.newsletter' => 'required|boolean',
                'preferences.system' => 'required|boolean',
            ]);

            $user = $request->user();
            $user->notification_preferences = $request->preferences;
            $user->save();

            return $this->sendResponse(
                $user->notification_preferences,
                'Notification preferences updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating notification preferences: ' . $e->getMessage());
        }
    }

    public function getPreferences(Request $request)
    {
        try {
            return $this->sendResponse(
                $request->user()->notification_preferences,
                'Notification preferences retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notification preferences: ' . $e->getMessage());
        }
    }

    public function subscribeToTopic(Request $request)
    {
        try {
            $request->validate([
                'topic' => 'required|string',
                'device_token' => 'required|string',
            ]);

            // TODO: Implement topic subscription logic (e.g., using Firebase Cloud Messaging)

            return $this->sendResponse(
                null,
                'Subscribed to topic successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error subscribing to topic: ' . $e->getMessage());
        }
    }

    public function unsubscribeFromTopic(Request $request)
    {
        try {
            $request->validate([
                'topic' => 'required|string',
                'device_token' => 'required|string',
            ]);

            // TODO: Implement topic unsubscription logic (e.g., using Firebase Cloud Messaging)

            return $this->sendResponse(
                null,
                'Unsubscribed from topic successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error unsubscribing from topic: ' . $e->getMessage());
        }
    }
} 