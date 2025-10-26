# Notification Delivery System: Phase 3 Implementation

## Overview
This document outlines the implementation of the notification delivery system with queue management, retry logic, rate limiting, and delivery tracking.

## 1. Notification Rate Limiter

### 1.1 Rate Limiter Service

**File**: `app/Services/NotificationRateLimiter.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NotificationRateLimiter
{
    private $limits = [
        'user_per_hour' => 10,
        'user_per_day' => 50,
        'global_per_minute' => 1000,
        'global_per_hour' => 10000,
    ];

    /**
     * Check if can send to user
     */
    public function canSendToUser($userId)
    {
        // Check hourly limit
        $hourlyKey = "notification_limit:user:{$userId}:hour:" . now()->format('Y-m-d-H');
        $hourlyCount = Cache::get($hourlyKey, 0);
        
        if ($hourlyCount >= $this->limits['user_per_hour']) {
            Log::warning("Hourly notification limit exceeded for user: {$userId}");
            return false;
        }

        // Check daily limit
        $dailyKey = "notification_limit:user:{$userId}:day:" . now()->format('Y-m-d');
        $dailyCount = Cache::get($dailyKey, 0);
        
        if ($dailyCount >= $this->limits['user_per_day']) {
            Log::warning("Daily notification limit exceeded for user: {$userId}");
            return false;
        }

        // Check global limits
        if (!$this->checkGlobalLimits()) {
            return false;
        }

        return true;
    }

    /**
     * Increment user notification count
     */
    public function incrementUserCount($userId)
    {
        $hourlyKey = "notification_limit:user:{$userId}:hour:" . now()->format('Y-m-d-H');
        $dailyKey = "notification_limit:user:{$userId}:day:" . now()->format('Y-m-d');

        Cache::increment($hourlyKey);
        Cache::increment($dailyKey);

        // Set expiration
        Cache::expire($hourlyKey, 3600); // 1 hour
        Cache::expire($dailyKey, 86400); // 24 hours
    }

    /**
     * Check global limits
     */
    private function checkGlobalLimits()
    {
        // Check per-minute limit
        $minuteKey = "notification_limit:global:minute:" . now()->format('Y-m-d-H-i');
        $minuteCount = Cache::get($minuteKey, 0);
        
        if ($minuteCount >= $this->limits['global_per_minute']) {
            Log::warning("Global per-minute notification limit exceeded");
            return false;
        }

        // Check per-hour limit
        $hourKey = "notification_limit:global:hour:" . now()->format('Y-m-d-H');
        $hourCount = Cache::get($hourKey, 0);
        
        if ($hourCount >= $this->limits['global_per_hour']) {
            Log::warning("Global per-hour notification limit exceeded");
            return false;
        }

        return true;
    }

    /**
     * Increment global notification count
     */
    public function incrementGlobalCount()
    {
        $minuteKey = "notification_limit:global:minute:" . now()->format('Y-m-d-H-i');
        $hourKey = "notification_limit:global:hour:" . now()->format('Y-m-d-H');

        Cache::increment($minuteKey);
        Cache::increment($hourKey);

        // Set expiration
        Cache::expire($minuteKey, 60); // 1 minute
        Cache::expire($hourKey, 3600); // 1 hour
    }

    /**
     * Get user notification count
     */
    public function getUserCount($userId, $period = 'hour')
    {
        $key = "notification_limit:user:{$userId}:{$period}:" . now()->format('Y-m-d-H');
        return Cache::get($key, 0);
    }

    /**
     * Get global notification count
     */
    public function getGlobalCount($period = 'hour')
    {
        $key = "notification_limit:global:{$period}:" . now()->format('Y-m-d-H');
        return Cache::get($key, 0);
    }

    /**
     * Reset limits for user
     */
    public function resetUserLimits($userId)
    {
        $hourlyKey = "notification_limit:user:{$userId}:hour:" . now()->format('Y-m-d-H');
        $dailyKey = "notification_limit:user:{$userId}:day:" . now()->format('Y-m-d-H');

        Cache::forget($hourlyKey);
        Cache::forget($dailyKey);
    }
}
```

## 2. Notification Delivery Tracking

### 2.1 Delivery Tracker Service

**File**: `app/Services/NotificationDeliveryTracker.php`
```php
<?php

namespace App\Services;

use App\Models\NotificationHistory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class NotificationDeliveryTracker
{
    /**
     * Track notification sent
     */
    public function trackSent($notificationId, $tokenId, $platform, $result)
    {
        try {
            $trackingData = [
                'notification_id' => $notificationId,
                'token_id' => $tokenId,
                'platform' => $platform,
                'status' => $result['success'] ? 'sent' : 'failed',
                'sent_at' => now(),
                'result' => $result,
            ];

            // Store in cache for quick access
            $key = "notification_tracking:{$notificationId}:{$tokenId}";
            Cache::put($key, $trackingData, 86400); // 24 hours

            // Log to database
            $this->logToDatabase($trackingData);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to track notification sent: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Track notification opened
     */
    public function trackOpened($notificationId, $tokenId, $userId = null)
    {
        try {
            $trackingData = [
                'notification_id' => $notificationId,
                'token_id' => $tokenId,
                'user_id' => $userId,
                'status' => 'opened',
                'opened_at' => now(),
            ];

            // Update cache
            $key = "notification_tracking:{$notificationId}:{$tokenId}";
            $existing = Cache::get($key, []);
            $existing['opened_at'] = now();
            $existing['status'] = 'opened';
            Cache::put($key, $existing, 86400);

            // Update database
            $this->updateDatabase($notificationId, $tokenId, $trackingData);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to track notification opened: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Track notification action
     */
    public function trackAction($notificationId, $tokenId, $action, $data = [])
    {
        try {
            $trackingData = [
                'notification_id' => $notificationId,
                'token_id' => $tokenId,
                'action' => $action,
                'action_data' => $data,
                'action_at' => now(),
            ];

            // Store action in cache
            $key = "notification_action:{$notificationId}:{$tokenId}";
            Cache::put($key, $trackingData, 86400);

            // Log action to database
            $this->logActionToDatabase($trackingData);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to track notification action: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get delivery statistics
     */
    public function getDeliveryStats($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(7);
        $endDate = $endDate ?? now();

        $stats = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_sent,
                SUM(CASE WHEN delivery_results LIKE "%success%true%" THEN 1 ELSE 0 END) as successful,
                SUM(CASE WHEN delivery_results LIKE "%success%false%" THEN 1 ELSE 0 END) as failed,
                platform,
                DATE(sent_at) as date
            ')
            ->groupBy('platform', 'date')
            ->get();

        return $stats;
    }

    /**
     * Get engagement statistics
     */
    public function getEngagementStats($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(7);
        $endDate = $endDate ?? now();

        $stats = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_sent,
                SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
                SUM(CASE WHEN action IS NOT NULL THEN 1 ELSE 0 END) as action_taken,
                platform,
                DATE(sent_at) as date
            ')
            ->groupBy('platform', 'date')
            ->get();

        return $stats;
    }

    /**
     * Log to database
     */
    private function logToDatabase($trackingData)
    {
        // Update notification history
        NotificationHistory::where('id', $trackingData['notification_id'])
            ->update([
                'delivery_status' => $trackingData['status'],
                'delivery_result' => json_encode($trackingData['result']),
                'delivered_at' => $trackingData['sent_at'],
            ]);
    }

    /**
     * Update database
     */
    private function updateDatabase($notificationId, $tokenId, $trackingData)
    {
        NotificationHistory::where('id', $notificationId)
            ->update([
                'opened_at' => $trackingData['opened_at'],
                'engagement_status' => 'opened',
            ]);
    }

    /**
     * Log action to database
     */
    private function logActionToDatabase($trackingData)
    {
        NotificationHistory::where('id', $trackingData['notification_id'])
            ->update([
                'action' => $trackingData['action'],
                'action_data' => json_encode($trackingData['action_data']),
                'action_at' => $trackingData['action_at'],
                'engagement_status' => 'action_taken',
            ]);
    }
}
```

## 3. Notification Queue Management

### 3.1 Queue Manager Service

**File**: `app/Services/NotificationQueueManager.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use App\Jobs\SendPushNotification;
use App\Jobs\SendBulkPushNotification;

class NotificationQueueManager
{
    private $rateLimiter;
    private $deliveryTracker;

    public function __construct()
    {
        $this->rateLimiter = new NotificationRateLimiter();
        $this->deliveryTracker = new NotificationDeliveryTracker();
    }

    /**
     * Queue single notification
     */
    public function queueNotification($token, $notification, $priority = 'normal')
    {
        try {
            // Check rate limiting
            if (!$this->rateLimiter->canSendToUser($token->user_id)) {
                Log::warning("Rate limit exceeded, notification queued for later", [
                    'user_id' => $token->user_id,
                ]);
                
                // Queue with delay
                Queue::later(now()->addMinutes(5), new SendPushNotification($token, $notification));
                return false;
            }

            // Increment counters
            $this->rateLimiter->incrementUserCount($token->user_id);
            $this->rateLimiter->incrementGlobalCount();

            // Queue notification
            $job = new SendPushNotification($token, $notification);
            
            switch ($priority) {
                case 'high':
                    Queue::pushOn('high', $job);
                    break;
                case 'low':
                    Queue::pushOn('low', $job);
                    break;
                default:
                    Queue::push($job);
                    break;
            }

            Log::info("Notification queued successfully", [
                'token_id' => $token->id,
                'user_id' => $token->user_id,
                'priority' => $priority,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to queue notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Queue bulk notifications
     */
    public function queueBulkNotifications($tokens, $notification, $priority = 'normal')
    {
        try {
            // Split into batches
            $batches = array_chunk($tokens, 100);
            
            foreach ($batches as $batch) {
                $job = new SendBulkPushNotification($batch, $notification);
                
                switch ($priority) {
                    case 'high':
                        Queue::pushOn('high', $job);
                        break;
                    case 'low':
                        Queue::pushOn('low', $job);
                        break;
                    default:
                        Queue::push($job);
                        break;
                }
            }

            Log::info("Bulk notifications queued", [
                'total_tokens' => count($tokens),
                'batches' => count($batches),
                'priority' => $priority,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to queue bulk notifications: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get queue statistics
     */
    public function getQueueStats()
    {
        $stats = [
            'pending' => Queue::size(),
            'high_priority' => Queue::size('high'),
            'low_priority' => Queue::size('low'),
            'failed' => Queue::failing()->count(),
        ];

        return $stats;
    }

    /**
     * Clear failed jobs
     */
    public function clearFailedJobs()
    {
        $failedJobs = Queue::failing();
        $count = $failedJobs->count();
        
        $failedJobs->each(function ($job) {
            $job->delete();
        });

        Log::info("Cleared {$count} failed notification jobs");
        return $count;
    }

    /**
     * Retry failed jobs
     */
    public function retryFailedJobs()
    {
        $failedJobs = Queue::failing();
        $count = 0;
        
        $failedJobs->each(function ($job) use (&$count) {
            if ($job->attempts() < 3) {
                $job->retry();
                $count++;
            }
        });

        Log::info("Retried {$count} failed notification jobs");
        return $count;
    }
}
```

## 4. Bulk Notification Job

### 4.1 Send Bulk Push Notification Job

**File**: `app/Jobs/SendBulkPushNotification.php`
```php
<?php

namespace App\Jobs;

use App\Services\APNsService;
use App\Services\FCMService;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBulkPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 2;
    public $timeout = 60;
    public $maxExceptions = 2;

    private $tokens;
    private $notification;

    public function __construct($tokens, $notification)
    {
        $this->tokens = $tokens;
        $this->notification = $notification;
    }

    public function handle()
    {
        try {
            // Group tokens by platform
            $groupedTokens = $this->groupTokensByPlatform();
            
            $results = [];
            
            // Send to each platform
            foreach ($groupedTokens as $platform => $tokens) {
                $result = $this->sendToPlatform($platform, $tokens);
                $results[$platform] = $result;
            }

            Log::info("Bulk notification sent", [
                'total_tokens' => count($this->tokens),
                'results' => $results,
            ]);

        } catch (\Exception $e) {
            Log::error("Bulk notification job failed: " . $e->getMessage());
            $this->fail($e);
        }
    }

    private function groupTokensByPlatform()
    {
        $grouped = [];
        
        foreach ($this->tokens as $token) {
            $platform = $token->platform;
            if (!isset($grouped[$platform])) {
                $grouped[$platform] = [];
            }
            $grouped[$platform][] = $token->token;
        }
        
        return $grouped;
    }

    private function sendToPlatform($platform, $tokens)
    {
        switch ($platform) {
            case 'ios':
                $service = new APNsService();
                return $this->sendToAPNs($service, $tokens);
                
            case 'android':
                $service = new FCMService();
                return $service->sendToMultiple($tokens, $this->notification);
                
            case 'web':
                $service = new WebPushService();
                return $this->sendToWebPush($service, $tokens);
                
            default:
                throw new \Exception("Unsupported platform: {$platform}");
        }
    }

    private function sendToAPNs($service, $tokens)
    {
        $results = [];
        
        foreach ($tokens as $token) {
            $result = $service->send($token, $this->notification);
            $results[] = $result;
        }
        
        return $results;
    }

    private function sendToWebPush($service, $tokens)
    {
        $results = [];
        
        foreach ($tokens as $token) {
            $result = $service->send($token, $this->notification);
            $results[] = $result;
        }
        
        return $results;
    }

    public function failed(\Throwable $exception)
    {
        Log::error("Bulk notification job permanently failed", [
            'total_tokens' => count($this->tokens),
            'error' => $exception->getMessage(),
        ]);
    }
}
```

## 5. Configuration

### 5.1 Push Notification Configuration

**File**: `config/push.php`
```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Push Notification Configuration
    |--------------------------------------------------------------------------
    */

    'default' => env('PUSH_DRIVER', 'laravel'),

    'drivers' => [
        'laravel' => [
            'driver' => 'laravel',
        ],
        'fcm' => [
            'driver' => 'fcm',
            'server_key' => env('FCM_SERVER_KEY'),
            'project_id' => env('FCM_PROJECT_ID'),
        ],
    ],

    'apns' => [
        'certificate_path' => env('APNS_CERTIFICATE_PATH'),
        'certificate_password' => env('APNS_CERTIFICATE_PASSWORD'),
        'bundle_id' => env('APNS_BUNDLE_ID'),
        'environment' => env('APNS_ENVIRONMENT', 'production'),
    ],

    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
        'project_id' => env('FCM_PROJECT_ID'),
        'sender_id' => env('FCM_SENDER_ID'),
    ],

    'web_push' => [
        'vapid_public_key' => env('VAPID_PUBLIC_KEY'),
        'vapid_private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT'),
    ],

    'rate_limiting' => [
        'user_per_hour' => env('NOTIFICATION_USER_PER_HOUR', 10),
        'user_per_day' => env('NOTIFICATION_USER_PER_DAY', 50),
        'global_per_minute' => env('NOTIFICATION_GLOBAL_PER_MINUTE', 1000),
        'global_per_hour' => env('NOTIFICATION_GLOBAL_PER_HOUR', 10000),
    ],

    'queue' => [
        'connection' => env('NOTIFICATION_QUEUE_CONNECTION', 'redis'),
        'queue' => env('NOTIFICATION_QUEUE', 'notifications'),
        'retry_after' => env('NOTIFICATION_RETRY_AFTER', 90),
        'tries' => env('NOTIFICATION_TRIES', 3),
    ],

    'templates' => [
        'cache_ttl' => env('NOTIFICATION_TEMPLATE_CACHE_TTL', 3600),
        'default_locale' => env('NOTIFICATION_DEFAULT_LOCALE', 'en'),
    ],
];
```

This notification delivery system provides comprehensive queue management, rate limiting, delivery tracking, and bulk notification support for efficient and reliable push notification delivery. 