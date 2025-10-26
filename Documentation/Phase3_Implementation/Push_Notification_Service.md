# Push Notification Service: Phase 3 Implementation

## Overview
This document outlines the implementation of a comprehensive push notification system to replace Firebase Cloud Messaging with a Laravel-based solution.

## 1. Push Notification Service Architecture

### 1.1 Core Service Class

**File**: `app/Services/PushNotificationService.php`
```php
<?php

namespace App\Services;

use App\Models\PushToken;
use App\Models\NotificationHistory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use App\Jobs\SendPushNotification;

class PushNotificationService
{
    private $apnsService;
    private $fcmService;
    private $webPushService;
    private $rateLimiter;

    public function __construct()
    {
        $this->apnsService = new APNsService();
        $this->fcmService = new FCMService();
        $this->webPushService = new WebPushService();
        $this->rateLimiter = new NotificationRateLimiter();
    }

    /**
     * Send push notification to user
     */
    public function sendToUser($userId, $title, $body, $data = [], $options = [])
    {
        // Check rate limiting
        if (!$this->rateLimiter->canSendToUser($userId)) {
            Log::warning("Rate limit exceeded for user: {$userId}");
            return false;
        }

        // Get user's device tokens
        $tokens = PushToken::where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        if ($tokens->isEmpty()) {
            Log::info("No active tokens found for user: {$userId}");
            return false;
        }

        // Send to each platform
        $results = [];
        foreach ($tokens as $token) {
            $result = $this->sendToDevice($token, $title, $body, $data, $options);
            $results[] = $result;
        }

        // Log notification
        $this->logNotification($userId, $title, $body, $data, $results);

        return $results;
    }

    /**
     * Send push notification to specific device
     */
    public function sendToDevice($token, $title, $body, $data = [], $options = [])
    {
        try {
            $notification = [
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'options' => $options,
            ];

            // Queue the notification for async delivery
            Queue::push(new SendPushNotification($token, $notification));

            return [
                'success' => true,
                'token_id' => $token->id,
                'platform' => $token->platform,
                'queued' => true,
            ];

        } catch (\Exception $e) {
            Log::error("Failed to queue notification for token {$token->id}: " . $e->getMessage());
            
            return [
                'success' => false,
                'token_id' => $token->id,
                'platform' => $token->platform,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send bulk notifications
     */
    public function sendBulk($userIds, $title, $body, $data = [], $options = [])
    {
        $results = [];
        
        foreach ($userIds as $userId) {
            $result = $this->sendToUser($userId, $title, $body, $data, $options);
            $results[$userId] = $result;
        }

        return $results;
    }

    /**
     * Send notification to all users
     */
    public function sendToAll($title, $body, $data = [], $options = [])
    {
        // Get all active tokens
        $tokens = PushToken::where('is_active', true)->get();
        
        $results = [];
        foreach ($tokens as $token) {
            $result = $this->sendToDevice($token, $title, $body, $data, $options);
            $results[] = $result;
        }

        return $results;
    }

    /**
     * Send notification based on user segment
     */
    public function sendToSegment($segment, $title, $body, $data = [], $options = [])
    {
        $userIds = $this->getUsersBySegment($segment);
        return $this->sendBulk($userIds, $title, $body, $data, $options);
    }

    /**
     * Register device token
     */
    public function registerToken($userId, $token, $platform, $deviceInfo = [])
    {
        try {
            // Check if token already exists
            $existingToken = PushToken::where('token', $token)->first();
            
            if ($existingToken) {
                // Update existing token
                $existingToken->update([
                    'user_id' => $userId,
                    'platform' => $platform,
                    'device_info' => $deviceInfo,
                    'is_active' => true,
                    'last_used' => now(),
                ]);
                
                return $existingToken;
            }

            // Create new token
            $pushToken = PushToken::create([
                'user_id' => $userId,
                'token' => $token,
                'platform' => $platform,
                'device_info' => $deviceInfo,
                'is_active' => true,
                'last_used' => now(),
            ]);

            Log::info("Device token registered", [
                'user_id' => $userId,
                'platform' => $platform,
                'token_id' => $pushToken->id,
            ]);

            return $pushToken;

        } catch (\Exception $e) {
            Log::error("Failed to register token: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Unregister device token
     */
    public function unregisterToken($token)
    {
        try {
            $pushToken = PushToken::where('token', $token)->first();
            
            if ($pushToken) {
                $pushToken->update(['is_active' => false]);
                
                Log::info("Device token unregistered", [
                    'token_id' => $pushToken->id,
                    'user_id' => $pushToken->user_id,
                ]);
            }

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to unregister token: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Validate device token
     */
    public function validateToken($token, $platform)
    {
        try {
            switch ($platform) {
                case 'ios':
                    return $this->apnsService->validateToken($token);
                case 'android':
                    return $this->fcmService->validateToken($token);
                case 'web':
                    return $this->webPushService->validateToken($token);
                default:
                    return false;
            }
        } catch (\Exception $e) {
            Log::error("Token validation failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get users by segment
     */
    private function getUsersBySegment($segment)
    {
        // Implement user segmentation logic
        switch ($segment) {
            case 'active_users':
                return \App\Models\User::where('last_login', '>', now()->subDays(7))->pluck('id');
            case 'new_users':
                return \App\Models\User::where('created_at', '>', now()->subDays(30))->pluck('id');
            case 'premium_users':
                return \App\Models\User::where('is_premium', true)->pluck('id');
            default:
                return [];
        }
    }

    /**
     * Log notification
     */
    private function logNotification($userId, $title, $body, $data, $results)
    {
        try {
            NotificationHistory::create([
                'user_id' => $userId,
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'delivery_results' => $results,
                'sent_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to log notification: " . $e->getMessage());
        }
    }
}
```

### 1.2 APNs Service (iOS)

**File**: `app/Services/APNsService.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class APNsService
{
    private $certificatePath;
    private $certificatePassword;
    private $environment;

    public function __construct()
    {
        $this->certificatePath = config('push.apns.certificate_path');
        $this->certificatePassword = config('push.apns.certificate_password');
        $this->environment = config('push.apns.environment', 'production');
    }

    /**
     * Send notification to iOS device
     */
    public function send($token, $notification)
    {
        try {
            $payload = $this->buildPayload($notification);
            
            $result = $this->sendToAPNs($token, $payload);
            
            if ($result['success']) {
                Log::info("APNs notification sent successfully", [
                    'token' => $token,
                    'notification_id' => $result['notification_id'],
                ]);
            } else {
                Log::error("APNs notification failed", [
                    'token' => $token,
                    'error' => $result['error'],
                ]);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error("APNs service error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build APNs payload
     */
    private function buildPayload($notification)
    {
        $payload = [
            'aps' => [
                'alert' => [
                    'title' => $notification['title'],
                    'body' => $notification['body'],
                ],
                'sound' => $notification['options']['sound'] ?? 'default',
                'badge' => $notification['options']['badge'] ?? 1,
                'category' => $notification['options']['category'] ?? 'default',
            ],
        ];

        // Add custom data
        if (!empty($notification['data'])) {
            $payload['aps']['data'] = $notification['data'];
        }

        // Add deep link
        if (!empty($notification['options']['deep_link'])) {
            $payload['aps']['data']['deep_link'] = $notification['options']['deep_link'];
        }

        return $payload;
    }

    /**
     * Send to APNs
     */
    private function sendToAPNs($token, $payload)
    {
        $url = $this->environment === 'production' 
            ? 'https://api.push.apple.com/3/device/'
            : 'https://api.sandbox.push.apple.com/3/device/';

        $headers = [
            'apns-topic: ' . config('push.apns.bundle_id'),
            'apns-push-type: alert',
            'apns-priority: 10',
            'apns-expiration: 0',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url . $token);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSLCERT, $this->certificatePath);
        curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $this->certificatePassword);
        curl_setopt($ch, CURLOPT_SSLKEY, $this->certificatePath);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'error' => $error,
            ];
        }

        if ($httpCode === 200) {
            return [
                'success' => true,
                'notification_id' => uniqid(),
            ];
        } else {
            return [
                'success' => false,
                'error' => "HTTP {$httpCode}: {$response}",
            ];
        }
    }

    /**
     * Validate APNs token
     */
    public function validateToken($token)
    {
        // APNs doesn't provide token validation endpoint
        // We can only validate format
        return preg_match('/^[a-f0-9]{64}$/', $token);
    }
}
```

### 1.3 FCM Service (Android)

**File**: `app/Services/FCMService.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class FCMService
{
    private $serverKey;
    private $projectId;

    public function __construct()
    {
        $this->serverKey = config('push.fcm.server_key');
        $this->projectId = config('push.fcm.project_id');
    }

    /**
     * Send notification to Android device
     */
    public function send($token, $notification)
    {
        try {
            $payload = $this->buildPayload($token, $notification);
            
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', $payload);

            $result = $response->json();

            if ($response->successful() && isset($result['success']) && $result['success'] > 0) {
                Log::info("FCM notification sent successfully", [
                    'token' => $token,
                    'message_id' => $result['results'][0]['message_id'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message_id' => $result['results'][0]['message_id'] ?? null,
                ];
            } else {
                $error = $result['results'][0]['error'] ?? 'Unknown error';
                Log::error("FCM notification failed", [
                    'token' => $token,
                    'error' => $error,
                ]);

                return [
                    'success' => false,
                    'error' => $error,
                ];
            }

        } catch (\Exception $e) {
            Log::error("FCM service error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build FCM payload
     */
    private function buildPayload($token, $notification)
    {
        $payload = [
            'to' => $token,
            'notification' => [
                'title' => $notification['title'],
                'body' => $notification['body'],
                'sound' => $notification['options']['sound'] ?? 'default',
                'icon' => $notification['options']['icon'] ?? 'ic_notification',
                'click_action' => $notification['options']['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
            ],
            'data' => $notification['data'] ?? [],
            'priority' => 'high',
            'content_available' => true,
        ];

        // Add deep link
        if (!empty($notification['options']['deep_link'])) {
            $payload['data']['deep_link'] = $notification['options']['deep_link'];
        }

        return $payload;
    }

    /**
     * Send to multiple devices
     */
    public function sendToMultiple($tokens, $notification)
    {
        try {
            $payload = [
                'registration_ids' => $tokens,
                'notification' => [
                    'title' => $notification['title'],
                    'body' => $notification['body'],
                    'sound' => $notification['options']['sound'] ?? 'default',
                    'icon' => $notification['options']['icon'] ?? 'ic_notification',
                    'click_action' => $notification['options']['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
                ],
                'data' => $notification['data'] ?? [],
                'priority' => 'high',
                'content_available' => true,
            ];

            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', $payload);

            return $response->json();

        } catch (\Exception $e) {
            Log::error("FCM bulk send error: " . $e->getMessage());
            return [
                'success' => 0,
                'failure' => count($tokens),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate FCM token
     */
    public function validateToken($token)
    {
        // FCM doesn't provide token validation endpoint
        // We can only validate format
        return preg_match('/^[a-zA-Z0-9:_-]+$/', $token);
    }
}
```

## 2. Notification Templates

### 2.1 Template System

**File**: `app/Services/NotificationTemplateService.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class NotificationTemplateService
{
    private $templates = [
        'order_status_updated' => [
            'title' => 'Order Status Update',
            'body' => 'Your order #{order_id} status has been updated to {status}',
            'data' => [
                'type' => 'order_update',
                'order_id' => '{order_id}',
                'status' => '{status}',
            ],
            'options' => [
                'sound' => 'default',
                'badge' => 1,
                'category' => 'order_update',
            ],
        ],
        'order_assigned' => [
            'title' => 'Order Assigned',
            'body' => 'Your order #{order_id} has been assigned to a driver',
            'data' => [
                'type' => 'order_assigned',
                'order_id' => '{order_id}',
                'driver_id' => '{driver_id}',
            ],
            'options' => [
                'sound' => 'default',
                'badge' => 1,
                'category' => 'order_assigned',
            ],
        ],
        'driver_location' => [
            'title' => 'Driver Location',
            'body' => 'Your driver is on the way to deliver your order',
            'data' => [
                'type' => 'driver_location',
                'order_id' => '{order_id}',
                'driver_id' => '{driver_id}',
            ],
            'options' => [
                'sound' => 'default',
                'badge' => 1,
                'category' => 'driver_location',
            ],
        ],
        'promotional' => [
            'title' => 'Special Offer',
            'body' => '{message}',
            'data' => [
                'type' => 'promotional',
                'offer_id' => '{offer_id}',
            ],
            'options' => [
                'sound' => 'default',
                'badge' => 1,
                'category' => 'promotional',
            ],
        ],
    ];

    /**
     * Get template
     */
    public function getTemplate($templateName)
    {
        return $this->templates[$templateName] ?? null;
    }

    /**
     * Render template with data
     */
    public function render($templateName, $data = [])
    {
        $template = $this->getTemplate($templateName);
        
        if (!$template) {
            throw new \Exception("Template '{$templateName}' not found");
        }

        $rendered = [];
        
        foreach ($template as $key => $value) {
            if (is_string($value)) {
                $rendered[$key] = $this->replacePlaceholders($value, $data);
            } elseif (is_array($value)) {
                $rendered[$key] = $this->replaceArrayPlaceholders($value, $data);
            } else {
                $rendered[$key] = $value;
            }
        }

        return $rendered;
    }

    /**
     * Replace placeholders in string
     */
    private function replacePlaceholders($string, $data)
    {
        foreach ($data as $key => $value) {
            $string = str_replace('{' . $key . '}', $value, $string);
        }
        
        return $string;
    }

    /**
     * Replace placeholders in array
     */
    private function replaceArrayPlaceholders($array, $data)
    {
        $result = [];
        
        foreach ($array as $key => $value) {
            if (is_string($value)) {
                $result[$key] = $this->replacePlaceholders($value, $data);
            } elseif (is_array($value)) {
                $result[$key] = $this->replaceArrayPlaceholders($value, $data);
            } else {
                $result[$key] = $value;
            }
        }
        
        return $result;
    }

    /**
     * Get all templates
     */
    public function getAllTemplates()
    {
        return $this->templates;
    }
}
```

## 3. Queue Job for Notification Delivery

### 3.1 Send Push Notification Job

**File**: `app/Jobs/SendPushNotification.php`
```php
<?php

namespace App\Jobs;

use App\Models\PushToken;
use App\Services\APNsService;
use App\Services\FCMService;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 30;
    public $maxExceptions = 3;

    private $token;
    private $notification;

    public function __construct($token, $notification)
    {
        $this->token = $token;
        $this->notification = $notification;
    }

    public function handle()
    {
        try {
            $result = $this->sendNotification();
            
            if ($result['success']) {
                $this->updateTokenUsage();
                Log::info("Push notification sent successfully", [
                    'token_id' => $this->token->id,
                    'platform' => $this->token->platform,
                ]);
            } else {
                $this->handleFailedDelivery($result['error']);
            }

        } catch (\Exception $e) {
            Log::error("Push notification job failed", [
                'token_id' => $this->token->id,
                'error' => $e->getMessage(),
            ]);
            
            $this->fail($e);
        }
    }

    private function sendNotification()
    {
        switch ($this->token->platform) {
            case 'ios':
                $service = new APNsService();
                break;
            case 'android':
                $service = new FCMService();
                break;
            case 'web':
                $service = new WebPushService();
                break;
            default:
                throw new \Exception("Unsupported platform: {$this->token->platform}");
        }

        return $service->send($this->token->token, $this->notification);
    }

    private function updateTokenUsage()
    {
        $this->token->update([
            'last_used' => now(),
            'usage_count' => $this->token->usage_count + 1,
        ]);
    }

    private function handleFailedDelivery($error)
    {
        // Check if token is invalid
        if (strpos($error, 'InvalidRegistration') !== false || 
            strpos($error, 'NotRegistered') !== false ||
            strpos($error, 'Unregistered') !== false) {
            
            // Deactivate invalid token
            $this->token->update(['is_active' => false]);
            
            Log::warning("Deactivated invalid token", [
                'token_id' => $this->token->id,
                'error' => $error,
            ]);
        } else {
            // Retry for other errors
            throw new \Exception($error);
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error("Push notification job permanently failed", [
            'token_id' => $this->token->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
```

This push notification service implementation provides a complete replacement for Firebase Cloud Messaging with enhanced features and better control over the notification delivery process. 