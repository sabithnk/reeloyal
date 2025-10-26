<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BusinessNotificationService extends BaseService
{
    public function __construct(BusinessNotification $model = null)
    {
        parent::__construct($model ?? new BusinessNotification());
    }

    /**
     * Create a new notification for a business
     */
    public function createNotification(
        Business $business,
        string $type,
        string $title,
        string $message,
        array $data = [],
        string $priority = 'normal',
        ?\DateTime $expiresAt = null
    ): BusinessNotification {
        try {
            return $business->notifications()->create([
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
                'priority' => $priority,
                'expires_at' => $expiresAt
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create business notification', [
                'business_id' => $business->id,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create multiple notifications for a business
     */
    public function createMany(
        Business $business,
        array $notifications
    ): Collection {
        $created = collect();

        foreach ($notifications as $notification) {
            try {
                $created->push($this->createNotification(
                    $business,
                    $notification['type'],
                    $notification['title'],
                    $notification['message'],
                    $notification['data'] ?? [],
                    $notification['priority'] ?? 'normal',
                    $notification['expires_at'] ?? null
                ));
            } catch (\Exception $e) {
                Log::error('Failed to create business notification in batch', [
                    'business_id' => $business->id,
                    'notification' => $notification,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $created;
    }

    /**
     * Mark notifications as read
     */
    public function markAsRead(Business $business, array $notificationIds = []): int
    {
        $query = $business->notifications()->unread();

        if (!empty($notificationIds)) {
            $query->whereIn('id', $notificationIds);
        }

        return $query->update([
            'is_read' => true,
            'read_at' => now()
        ]);
    }

    /**
     * Mark notifications as unread
     */
    public function markAsUnread(Business $business, array $notificationIds): int
    {
        return $business->notifications()
            ->whereIn('id', $notificationIds)
            ->update([
                'is_read' => false,
                'read_at' => null
            ]);
    }

    /**
     * Delete notifications
     */
    public function deleteNotifications(Business $business, array $notificationIds): int
    {
        return $business->notifications()
            ->whereIn('id', $notificationIds)
            ->delete();
    }

    /**
     * Get unread notifications count
     */
    public function getUnreadCount(Business $business): int
    {
        return $business->notifications()
            ->unread()
            ->active()
            ->count();
    }

    /**
     * Get notifications with pagination
     */
    public function getNotifications(Business $business, array $filters = []): array
    {
        try {
            $query = $business->notifications()
                ->with('notificationRecipients');

            if (isset($filters['type'])) {
                $query->byType($filters['type']);
            }

            if (isset($filters['priority'])) {
                $query->byPriority($filters['priority']);
            }

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (isset($filters['scheduled'])) {
                $query->scheduled();
            }

            if (isset($filters['expired'])) {
                $query->expired();
            }

            if (isset($filters['active'])) {
                $query->active();
            }

            $notifications = $query->latest()->paginate($filters['per_page'] ?? 10);

            return [
                'notifications' => $notifications->items(),
                'pagination' => [
                    'total' => $notifications->total(),
                    'per_page' => $notifications->perPage(),
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage()
                ]
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get business notifications', [
                'business_id' => $business->id,
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Create order notification
     */
    public function createOrderNotification(
        Business $business,
        array $orderData
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'order',
            'New Order Received',
            "You have received a new order #{$orderData['order_number']}",
            $orderData,
            'high'
        );
    }

    /**
     * Create review notification
     */
    public function createReviewNotification(
        Business $business,
        array $reviewData
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'review',
            'New Review Received',
            "You have received a new {$reviewData['rating']}-star review",
            $reviewData,
            'normal'
        );
    }

    /**
     * Create appointment notification
     */
    public function createAppointmentNotification(
        Business $business,
        array $appointmentData
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'appointment',
            'New Appointment',
            "New appointment scheduled for {$appointmentData['date']}",
            $appointmentData,
            'high'
        );
    }

    /**
     * Create verification notification
     */
    public function createVerificationNotification(
        Business $business,
        string $status
    ): BusinessNotification {
        $title = $status === 'approved' ? 'Verification Approved' : 'Verification Rejected';
        $message = $status === 'approved'
            ? 'Your business verification has been approved'
            : 'Your business verification has been rejected';

        return $this->createNotification(
            $business,
            'verification',
            $title,
            $message,
            ['status' => $status],
            'high'
        );
    }

    /**
     * Create system notification
     */
    public function createSystemNotification(
        Business $business,
        string $title,
        string $message,
        array $data = []
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'system',
            $title,
            $message,
            $data,
            'normal'
        );
    }

    /**
     * Create loyalty notification
     */
    public function createLoyaltyNotification(
        Business $business,
        array $loyaltyData
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'loyalty',
            'Loyalty Points Update',
            "Customer earned {$loyaltyData['points']} loyalty points",
            $loyaltyData,
            'normal'
        );
    }

    /**
     * Create staff notification
     */
    public function createStaffNotification(
        Business $business,
        array $staffData
    ): BusinessNotification {
        return $this->createNotification(
            $business,
            'staff',
            'Staff Update',
            $staffData['message'],
            $staffData,
            'normal'
        );
    }

    /**
     * Update a notification
     */
    public function updateNotification(BusinessNotification $notification, array $data): BusinessNotification
    {
        try {
            DB::beginTransaction();

            $notification->update([
                'type' => $data['type'] ?? $notification->type,
                'title' => $data['title'] ?? $notification->title,
                'message' => $data['message'] ?? $notification->message,
                'data' => $data['data'] ?? $notification->data,
                'priority' => $data['priority'] ?? $notification->priority,
                'scheduled_at' => $data['scheduled_at'] ?? $notification->scheduled_at,
                'expires_at' => $data['expires_at'] ?? $notification->expires_at,
                'is_broadcast' => $data['is_broadcast'] ?? $notification->is_broadcast,
                'recipients' => $data['recipients'] ?? $notification->recipients
            ]);

            DB::commit();

            return $notification->load('notificationRecipients');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update notification', [
                'notification_id' => $notification->id,
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Delete a notification
     */
    public function deleteNotification(BusinessNotification $notification): void
    {
        try {
            $notification->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete notification', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Archive notification
     */
    public function archiveNotification(BusinessNotification $notification): void
    {
        try {
            $notification->archive();
        } catch (\Exception $e) {
            Log::error('Failed to archive notification', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Unarchive notification
     */
    public function unarchiveNotification(BusinessNotification $notification): void
    {
        try {
            $notification->unarchive();
        } catch (\Exception $e) {
            Log::error('Failed to unarchive notification', [
                'notification_id' => $notification->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Schedule notification
     */
    public function scheduleNotification(BusinessNotification $notification, $datetime): void
    {
        try {
            $notification->schedule($datetime);
        } catch (\Exception $e) {
            Log::error('Failed to schedule notification', [
                'notification_id' => $notification->id,
                'datetime' => $datetime,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Set notification expiry
     */
    public function setNotificationExpiry(BusinessNotification $notification, $datetime): void
    {
        try {
            $notification->setExpiry($datetime);
        } catch (\Exception $e) {
            Log::error('Failed to set notification expiry', [
                'notification_id' => $notification->id,
                'datetime' => $datetime,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Add recipient to notification
     */
    public function addRecipient(BusinessNotification $notification, User $user): void
    {
        try {
            $notification->addRecipient($user->id);
        } catch (\Exception $e) {
            Log::error('Failed to add notification recipient', [
                'notification_id' => $notification->id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Remove recipient from notification
     */
    public function removeRecipient(BusinessNotification $notification, User $user): void
    {
        try {
            $notification->removeRecipient($user->id);
        } catch (\Exception $e) {
            Log::error('Failed to remove notification recipient', [
                'notification_id' => $notification->id,
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get notification statistics
     */
    public function getNotificationStats(Business $business): array
    {
        try {
            $notifications = $business->notifications;

            return [
                'total' => $notifications->count(),
                'unread' => $notifications->where('status', 'unread')->count(),
                'read' => $notifications->where('status', 'read')->count(),
                'archived' => $notifications->where('status', 'archived')->count(),
                'scheduled' => $notifications->whereNotNull('scheduled_at')
                    ->where('scheduled_at', '>', now())
                    ->count(),
                'expired' => $notifications->whereNotNull('expires_at')
                    ->where('expires_at', '<', now())
                    ->count(),
                'by_type' => $notifications->groupBy('type')
                    ->map(function ($group) {
                        return $group->count();
                    })
                    ->toArray(),
                'by_priority' => $notifications->groupBy('priority')
                    ->map(function ($group) {
                        return $group->count();
                    })
                    ->toArray()
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get notification statistics', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
} 