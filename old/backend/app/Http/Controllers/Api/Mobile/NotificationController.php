<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\BaseController;
use App\Http\Resources\NotificationResource;
use App\Models\Business;
use App\Models\BusinessNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends BaseController
{
    /**
     * List notifications
     */
    public function index(Request $request)
    {
        try {
            $query = BusinessNotification::query()
                ->whereHas('recipients', function ($q) {
                    $q->where('user_id', Auth::id());
                });

            // Apply filters
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('priority')) {
                $query->where('priority', $request->priority);
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('read')) {
                $query->whereHas('recipients', function ($q) use ($request) {
                    $q->where('read_at', $request->read ? '!=' : '=', null);
                });
            }

            if ($request->has('archived')) {
                $query->where('archived_at', $request->archived ? '!=' : '=', null);
            }

            // Apply sorting
            if ($request->has('sort')) {
                switch ($request->sort) {
                    case 'priority':
                        $query->orderBy('priority', 'desc');
                        break;
                    case 'oldest':
                        $query->oldest();
                        break;
                    default:
                        $query->latest();
                }
            } else {
                $query->latest();
            }

            $notifications = $query->paginate(15);

            return $this->sendPaginatedResponse(
                NotificationResource::collection($notifications),
                'Notifications retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notifications: ' . $e->getMessage());
        }
    }

    /**
     * Show notification details
     */
    public function show(Business $business, BusinessNotification $notification)
    {
        try {
            $recipient = $notification->recipients()
                ->where('user_id', Auth::id())
                ->first();

            if (!$recipient) {
                return $this->sendForbiddenError('You are not authorized to view this notification');
            }

            // Mark as read if not already read
            if (!$recipient->read_at) {
                $recipient->update(['read_at' => now()]);
            }

            return $this->sendResponse(
                new NotificationResource($notification),
                'Notification retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving notification: ' . $e->getMessage());
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Business $business, BusinessNotification $notification)
    {
        try {
            $recipient = $notification->recipients()
                ->where('user_id', Auth::id())
                ->first();

            if (!$recipient) {
                return $this->sendForbiddenError('You are not authorized to mark this notification as read');
            }

            if (!$recipient->read_at) {
                $recipient->update(['read_at' => now()]);
            }

            return $this->sendResponse(
                new NotificationResource($notification),
                'Notification marked as read successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking notification as read: ' . $e->getMessage());
        }
    }

    /**
     * Archive notification
     */
    public function archive(Business $business, BusinessNotification $notification)
    {
        try {
            if ($notification->archived_at) {
                return $this->errorResponse('Notification is already archived');
            }

            $notification->update([
                'archived_at' => now()
            ]);

            return $this->resourceResponse(
                new NotificationResource($notification),
                'Notification archived successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse($e->getMessage());
        }
    }

    /**
     * Get unread notifications count
     */
    public function unreadCount(Business $business)
    {
        try {
            $count = $business->notifications()
                ->whereNull('read_at')
                ->whereNull('archived_at')
                ->count();

            return $this->successResponse(
                ['count' => $count],
                'Unread notifications count retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse($e->getMessage());
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        try {
            $query = BusinessNotification::query()
                ->whereHas('recipients', function ($q) {
                    $q->where('user_id', Auth::id())
                        ->whereNull('read_at');
                });

            // Apply filters
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('priority')) {
                $query->where('priority', $request->priority);
            }

            $notifications = $query->get();

            foreach ($notifications as $notification) {
                $notification->recipients()
                    ->where('user_id', Auth::id())
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
            }

            return $this->sendResponse(
                null,
                'All notifications marked as read successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error marking all notifications as read: ' . $e->getMessage());
        }
    }

    /**
     * Archive all notifications
     */
    public function archiveAll(Business $business)
    {
        try {
            $business->notifications()
                ->whereNull('archived_at')
                ->update([
                    'archived_at' => now()
                ]);

            return $this->successResponse(
                null,
                'All notifications archived successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse($e->getMessage());
        }
    }

    /**
     * Get notification preferences
     */
    public function preferences(Business $business)
    {
        try {
            $preferences = $business->notificationPreferences()
                ->where('user_id', Auth::id())
                ->first();

            return $this->successResponse(
                $preferences,
                'Notification preferences retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse($e->getMessage());
        }
    }

    /**
     * Update notification preferences
     */
    public function updatePreferences(Request $request, Business $business)
    {
        try {
            $validated = $request->validate([
                'email_notifications' => 'boolean',
                'push_notifications' => 'boolean',
                'sms_notifications' => 'boolean',
                'notification_types' => 'array',
                'notification_types.*' => 'string|in:order,payment,promotion,system'
            ]);

            $preferences = $business->notificationPreferences()
                ->updateOrCreate(
                    ['user_id' => Auth::id()],
                    $validated
                );

            return $this->successResponse(
                $preferences,
                'Notification preferences updated successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse($e->getMessage());
        }
    }
} 