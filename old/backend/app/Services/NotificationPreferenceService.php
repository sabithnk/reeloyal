<?php

namespace App\Services;

use App\Models\User;
use App\Models\NotificationPreference;
use Illuminate\Support\Collection;

class NotificationPreferenceService
{
    /**
     * Get user's notification preferences
     */
    public function getPreferences(User $user): NotificationPreference
    {
        return $user->notificationPreference ?? $this->createDefaultPreferences($user);
    }

    /**
     * Create default notification preferences
     */
    protected function createDefaultPreferences(User $user): NotificationPreference
    {
        return $user->notificationPreference()->create([
            'email_notifications' => true,
            'push_notifications' => true,
            'in_app_notifications' => true,
            'notification_types' => [
                'new_message' => true,
                'new_announcement' => true,
                'task_reminder' => true,
                'event_reminder' => true,
                'mention' => true,
                'reaction' => true
            ],
            'quiet_hours_start' => '22:00',
            'quiet_hours_end' => '08:00',
            'timezone' => $user->timezone ?? 'UTC'
        ]);
    }

    /**
     * Update notification preferences
     */
    public function updatePreferences(User $user, array $data): NotificationPreference
    {
        $preferences = $this->getPreferences($user);
        
        $preferences->update([
            'email_notifications' => $data['email_notifications'] ?? $preferences->email_notifications,
            'push_notifications' => $data['push_notifications'] ?? $preferences->push_notifications,
            'in_app_notifications' => $data['in_app_notifications'] ?? $preferences->in_app_notifications,
            'notification_types' => array_merge(
                $preferences->notification_types ?? [],
                $data['notification_types'] ?? []
            ),
            'quiet_hours_start' => $data['quiet_hours_start'] ?? $preferences->quiet_hours_start,
            'quiet_hours_end' => $data['quiet_hours_end'] ?? $preferences->quiet_hours_end,
            'timezone' => $data['timezone'] ?? $preferences->timezone
        ]);

        return $preferences->fresh();
    }

    /**
     * Check if user should receive a notification
     */
    public function shouldNotify(User $user, string $type): bool
    {
        $preferences = $this->getPreferences($user);

        // Check if notifications are enabled
        if (!$preferences->in_app_notifications) {
            return false;
        }

        // Check if this type of notification is enabled
        if (!($preferences->notification_types[$type] ?? false)) {
            return false;
        }

        // Check quiet hours
        if ($this->isInQuietHours($preferences)) {
            return false;
        }

        return true;
    }

    /**
     * Check if current time is in quiet hours
     */
    protected function isInQuietHours(NotificationPreference $preferences): bool
    {
        $now = now()->setTimezone($preferences->timezone);
        $currentTime = $now->format('H:i');
        
        $start = $preferences->quiet_hours_start;
        $end = $preferences->quiet_hours_end;

        if ($start <= $end) {
            return $currentTime >= $start && $currentTime <= $end;
        } else {
            // Handle overnight quiet hours
            return $currentTime >= $start || $currentTime <= $end;
        }
    }

    /**
     * Get notification channels for user
     */
    public function getNotificationChannels(User $user): array
    {
        $preferences = $this->getPreferences($user);
        $channels = [];

        if ($preferences->email_notifications) {
            $channels[] = 'mail';
        }

        if ($preferences->push_notifications) {
            $channels[] = 'database';
        }

        return $channels;
    }

    /**
     * Reset notification preferences to default
     */
    public function resetToDefault(User $user): NotificationPreference
    {
        $preferences = $this->getPreferences($user);
        $preferences->delete();
        
        return $this->createDefaultPreferences($user);
    }

    /**
     * Get users who should receive a specific notification
     */
    public function getUsersForNotification(string $type, array $filters = []): Collection
    {
        $query = User::whereHas('notificationPreference', function ($query) use ($type) {
            $query->where('in_app_notifications', true)
                ->whereJsonContains('notification_types->' . $type, true);
        });

        // Apply additional filters
        if (isset($filters['business_id'])) {
            $query->whereHas('businesses', function ($q) use ($filters) {
                $q->where('businesses.id', $filters['business_id']);
            });
        }

        if (isset($filters['chapter_id'])) {
            $query->whereHas('chapters', function ($q) use ($filters) {
                $q->where('chapters.id', $filters['chapter_id']);
            });
        }

        return $query->get();
    }
} 