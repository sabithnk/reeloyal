# Performance Optimization: Phase 2 Implementation

## Overview
This document outlines the performance optimization strategies for the real-time features implementation to ensure high performance and scalability while replacing Firebase real-time functionality.

## 1. Connection Pooling and Management

### 1.1 WebSocket Connection Pool

**File**: `app/Services/WebSocketConnectionPool.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class WebSocketConnectionPool
{
    private $redis;
    private $maxConnectionsPerUser = 3;
    private $connectionTimeout = 3600; // 1 hour

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    /**
     * Register a new WebSocket connection
     */
    public function registerConnection($userId, $connectionId, $channel = null)
    {
        $key = "user_connections:{$userId}";
        
        // Check connection limit
        $currentConnections = $this->redis->zcard($key);
        
        if ($currentConnections >= $this->maxConnectionsPerUser) {
            // Remove oldest connection
            $oldestConnection = $this->redis->zrange($key, 0, 0, 'WITHSCORES');
            if (!empty($oldestConnection)) {
                $oldConnectionId = array_key_first($oldestConnection);
                $this->removeConnection($userId, $oldConnectionId);
            }
        }

        // Add new connection
        $this->redis->zadd($key, time(), $connectionId);
        
        // Set connection metadata
        $metadata = [
            'user_id' => $userId,
            'channel' => $channel,
            'connected_at' => time(),
            'last_activity' => time(),
        ];
        
        $this->redis->hset("connection:{$connectionId}", $metadata);
        $this->redis->expire("connection:{$connectionId}", $this->connectionTimeout);

        Log::info("WebSocket connection registered", [
            'user_id' => $userId,
            'connection_id' => $connectionId,
            'channel' => $channel,
        ]);
    }

    /**
     * Remove a WebSocket connection
     */
    public function removeConnection($userId, $connectionId)
    {
        $key = "user_connections:{$userId}";
        
        $this->redis->zrem($key, $connectionId);
        $this->redis->del("connection:{$connectionId}");

        Log::info("WebSocket connection removed", [
            'user_id' => $userId,
            'connection_id' => $connectionId,
        ]);
    }

    /**
     * Update connection activity
     */
    public function updateActivity($connectionId)
    {
        $this->redis->hset("connection:{$connectionId}", 'last_activity', time());
    }

    /**
     * Get active connections for a user
     */
    public function getUserConnections($userId)
    {
        $key = "user_connections:{$userId}";
        $connectionIds = $this->redis->zrange($key, 0, -1);
        
        $connections = [];
        foreach ($connectionIds as $connectionId) {
            $metadata = $this->redis->hgetall("connection:{$connectionId}");
            if (!empty($metadata)) {
                $connections[] = $metadata;
            }
        }
        
        return $connections;
    }

    /**
     * Clean up inactive connections
     */
    public function cleanupInactiveConnections()
    {
        $pattern = "connection:*";
        $keys = $this->redis->keys($pattern);
        
        $now = time();
        $inactiveThreshold = $now - 300; // 5 minutes
        
        foreach ($keys as $key) {
            $metadata = $this->redis->hgetall($key);
            if (!empty($metadata) && $metadata['last_activity'] < $inactiveThreshold) {
                $connectionId = str_replace('connection:', '', $key);
                $userId = $metadata['user_id'];
                
                $this->removeConnection($userId, $connectionId);
            }
        }
    }
}
```

### 1.2 Connection Monitoring

**File**: `app/Console/Commands/MonitorWebSocketConnections.php`
```php
<?php

namespace App\Console\Commands;

use App\Services\WebSocketConnectionPool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonitorWebSocketConnections extends Command
{
    protected $signature = 'websocket:monitor';
    protected $description = 'Monitor and cleanup WebSocket connections';

    public function handle(WebSocketConnectionPool $connectionPool)
    {
        $this->info('Starting WebSocket connection monitoring...');
        
        // Cleanup inactive connections
        $connectionPool->cleanupInactiveConnections();
        
        // Log connection statistics
        $this->logConnectionStats();
        
        $this->info('WebSocket connection monitoring completed.');
    }

    private function logConnectionStats()
    {
        $redis = \Redis::connection();
        
        // Get total active connections
        $connectionKeys = $redis->keys('user_connections:*');
        $totalConnections = 0;
        
        foreach ($connectionKeys as $key) {
            $totalConnections += $redis->zcard($key);
        }
        
        Log::info('WebSocket connection statistics', [
            'total_users' => count($connectionKeys),
            'total_connections' => $totalConnections,
            'timestamp' => now()->toISOString(),
        ]);
    }
}
```

## 2. Event Batching and Optimization

### 2.1 Event Batcher Service

**File**: `app/Services/EventBatcher.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class EventBatcher
{
    private $redis;
    private $batchSize = 10;
    private $batchTimeout = 5; // seconds

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    /**
     * Add event to batch
     */
    public function addToBatch($eventType, $channel, $data, $priority = 'normal')
    {
        $batchKey = "event_batch:{$eventType}:{$channel}";
        $eventId = uniqid();
        
        $event = [
            'id' => $eventId,
            'type' => $eventType,
            'channel' => $channel,
            'data' => $data,
            'priority' => $priority,
            'timestamp' => time(),
        ];
        
        // Add to batch
        $this->redis->lpush($batchKey, json_encode($event));
        
        // Set batch timeout
        $this->redis->expire($batchKey, $this->batchTimeout);
        
        // Check if batch is ready to process
        $batchSize = $this->redis->llen($batchKey);
        
        if ($batchSize >= $this->batchSize) {
            $this->processBatch($eventType, $channel);
        }
        
        return $eventId;
    }

    /**
     * Process event batch
     */
    public function processBatch($eventType, $channel)
    {
        $batchKey = "event_batch:{$eventType}:{$channel}";
        $events = [];
        
        // Get all events from batch
        while ($event = $this->redis->rpop($batchKey)) {
            $events[] = json_decode($event, true);
        }
        
        if (empty($events)) {
            return;
        }
        
        // Sort events by priority
        usort($events, function($a, $b) {
            $priorities = ['critical' => 4, 'high' => 3, 'normal' => 2, 'low' => 1];
            return $priorities[$b['priority']] - $priorities[$a['priority']];
        });
        
        // Deduplicate events
        $events = $this->deduplicateEvents($events);
        
        // Broadcast batched events
        $this->broadcastBatchedEvents($events);
        
        Log::info('Event batch processed', [
            'event_type' => $eventType,
            'channel' => $channel,
            'event_count' => count($events),
        ]);
    }

    /**
     * Deduplicate events
     */
    private function deduplicateEvents($events)
    {
        $deduplicated = [];
        $seen = [];
        
        foreach ($events as $event) {
            $key = $event['type'] . ':' . md5(json_encode($event['data']));
            
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $deduplicated[] = $event;
            }
        }
        
        return $deduplicated;
    }

    /**
     * Broadcast batched events
     */
    private function broadcastBatchedEvents($events)
    {
        foreach ($events as $event) {
            // Create appropriate event class based on type
            $eventClass = $this->getEventClass($event['type']);
            
            if ($eventClass) {
                event(new $eventClass(
                    $event['data']['order_id'] ?? null,
                    $event['data']['status'] ?? null,
                    $event['data']['driver_id'] ?? null,
                    $event['data']['customer_id'] ?? null,
                    $event['data']['vendor_id'] ?? null,
                    $event['data']
                ));
            }
        }
    }

    /**
     * Get event class by type
     */
    private function getEventClass($eventType)
    {
        $eventClasses = [
            'order.status.updated' => \App\Events\OrderStatusUpdated::class,
            'order.assigned' => \App\Events\NewOrderAssigned::class,
            'driver.location.updated' => \App\Events\DriverLocationUpdated::class,
            'notification.sent' => \App\Events\PushNotificationSent::class,
        ];
        
        return $eventClasses[$eventType] ?? null;
    }

    /**
     * Process all pending batches
     */
    public function processAllBatches()
    {
        $batchKeys = $this->redis->keys('event_batch:*');
        
        foreach ($batchKeys as $key) {
            $parts = explode(':', $key);
            if (count($parts) >= 3) {
                $eventType = $parts[1];
                $channel = $parts[2];
                $this->processBatch($eventType, $channel);
            }
        }
    }
}
```

### 2.2 Batch Processing Command

**File**: `app/Console/Commands/ProcessEventBatches.php`
```php
<?php

namespace App\Console\Commands;

use App\Services\EventBatcher;
use Illuminate\Console\Command;

class ProcessEventBatches extends Command
{
    protected $signature = 'events:process-batches';
    protected $description = 'Process pending event batches';

    public function handle(EventBatcher $eventBatcher)
    {
        $this->info('Processing event batches...');
        
        $eventBatcher->processAllBatches();
        
        $this->info('Event batches processed successfully.');
    }
}
```

## 3. Caching Strategy

### 3.1 Real-time Data Cache

**File**: `app/Services/RealTimeCache.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class RealTimeCache
{
    private $redis;
    private $defaultTtl = 3600; // 1 hour

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    /**
     * Cache order data
     */
    public function cacheOrder($orderId, $data, $ttl = null)
    {
        $key = "order:{$orderId}";
        $ttl = $ttl ?? $this->defaultTtl;
        
        $this->redis->setex($key, $ttl, json_encode($data));
        
        // Add to order index
        $this->redis->sadd('orders:active', $orderId);
    }

    /**
     * Get cached order data
     */
    public function getOrder($orderId)
    {
        $key = "order:{$orderId}";
        $data = $this->redis->get($key);
        
        return $data ? json_decode($data, true) : null;
    }

    /**
     * Cache driver location
     */
    public function cacheDriverLocation($driverId, $data, $ttl = 300) // 5 minutes
    {
        $key = "driver:location:{$driverId}";
        
        $this->redis->setex($key, $ttl, json_encode($data));
        
        // Add to driver index
        $this->redis->sadd('drivers:online', $driverId);
    }

    /**
     * Get cached driver location
     */
    public function getDriverLocation($driverId)
    {
        $key = "driver:location:{$driverId}";
        $data = $this->redis->get($key);
        
        return $data ? json_decode($data, true) : null;
    }

    /**
     * Cache nearby drivers
     */
    public function cacheNearbyDrivers($latitude, $longitude, $radius, $drivers, $ttl = 60) // 1 minute
    {
        $key = "nearby_drivers:{$latitude}:{$longitude}:{$radius}";
        
        $this->redis->setex($key, $ttl, json_encode($drivers));
    }

    /**
     * Get cached nearby drivers
     */
    public function getNearbyDrivers($latitude, $longitude, $radius)
    {
        $key = "nearby_drivers:{$latitude}:{$longitude}:{$radius}";
        $data = $this->redis->get($key);
        
        return $data ? json_decode($data, true) : null;
    }

    /**
     * Cache user notifications
     */
    public function cacheUserNotifications($userId, $notifications, $ttl = 1800) // 30 minutes
    {
        $key = "user:notifications:{$userId}";
        
        $this->redis->setex($key, $ttl, json_encode($notifications));
    }

    /**
     * Get cached user notifications
     */
    public function getUserNotifications($userId)
    {
        $key = "user:notifications:{$userId}";
        $data = $this->redis->get($key);
        
        return $data ? json_decode($data, true) : null;
    }

    /**
     * Invalidate cache by pattern
     */
    public function invalidatePattern($pattern)
    {
        $keys = $this->redis->keys($pattern);
        
        if (!empty($keys)) {
            $this->redis->del($keys);
        }
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats()
    {
        $stats = [
            'active_orders' => $this->redis->scard('orders:active'),
            'online_drivers' => $this->redis->scard('drivers:online'),
            'total_keys' => $this->redis->dbsize(),
        ];
        
        return $stats;
    }
}
```

## 4. Performance Monitoring

### 4.1 Real-time Performance Monitor

**File**: `app/Services/PerformanceMonitor.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PerformanceMonitor
{
    private $redis;
    private $metrics = [];

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    /**
     * Record event processing time
     */
    public function recordEventProcessingTime($eventType, $processingTime)
    {
        $key = "metrics:event_processing:{$eventType}";
        
        $this->redis->lpush($key, $processingTime);
        $this->redis->ltrim($key, 0, 999); // Keep last 1000 records
        $this->redis->expire($key, 86400); // 24 hours
    }

    /**
     * Record WebSocket connection time
     */
    public function recordConnectionTime($connectionTime)
    {
        $key = "metrics:connection_time";
        
        $this->redis->lpush($key, $connectionTime);
        $this->redis->ltrim($key, 0, 999);
        $this->redis->expire($key, 86400);
    }

    /**
     * Record event delivery time
     */
    public function recordEventDeliveryTime($eventType, $deliveryTime)
    {
        $key = "metrics:event_delivery:{$eventType}";
        
        $this->redis->lpush($key, $deliveryTime);
        $this->redis->ltrim($key, 0, 999);
        $this->redis->expire($key, 86400);
    }

    /**
     * Get performance metrics
     */
    public function getMetrics()
    {
        $metrics = [
            'event_processing' => $this->getEventProcessingMetrics(),
            'connection_time' => $this->getConnectionTimeMetrics(),
            'event_delivery' => $this->getEventDeliveryMetrics(),
            'cache_stats' => $this->getCacheStats(),
            'timestamp' => now()->toISOString(),
        ];
        
        return $metrics;
    }

    /**
     * Get event processing metrics
     */
    private function getEventProcessingMetrics()
    {
        $eventTypes = ['order.status.updated', 'driver.location.updated', 'notification.sent'];
        $metrics = [];
        
        foreach ($eventTypes as $eventType) {
            $key = "metrics:event_processing:{$eventType}";
            $times = $this->redis->lrange($key, 0, -1);
            
            if (!empty($times)) {
                $times = array_map('floatval', $times);
                $metrics[$eventType] = [
                    'count' => count($times),
                    'average' => array_sum($times) / count($times),
                    'min' => min($times),
                    'max' => max($times),
                    'p95' => $this->percentile($times, 95),
                ];
            }
        }
        
        return $metrics;
    }

    /**
     * Get connection time metrics
     */
    private function getConnectionTimeMetrics()
    {
        $key = "metrics:connection_time";
        $times = $this->redis->lrange($key, 0, -1);
        
        if (!empty($times)) {
            $times = array_map('floatval', $times);
            return [
                'count' => count($times),
                'average' => array_sum($times) / count($times),
                'min' => min($times),
                'max' => max($times),
                'p95' => $this->percentile($times, 95),
            ];
        }
        
        return null;
    }

    /**
     * Get event delivery metrics
     */
    private function getEventDeliveryMetrics()
    {
        $eventTypes = ['order.status.updated', 'driver.location.updated', 'notification.sent'];
        $metrics = [];
        
        foreach ($eventTypes as $eventType) {
            $key = "metrics:event_delivery:{$eventType}";
            $times = $this->redis->lrange($key, 0, -1);
            
            if (!empty($times)) {
                $times = array_map('floatval', $times);
                $metrics[$eventType] = [
                    'count' => count($times),
                    'average' => array_sum($times) / count($times),
                    'min' => min($times),
                    'max' => max($times),
                    'p95' => $this->percentile($times, 95),
                ];
            }
        }
        
        return $metrics;
    }

    /**
     * Get cache statistics
     */
    private function getCacheStats()
    {
        $cacheService = new RealTimeCache();
        return $cacheService->getCacheStats();
    }

    /**
     * Calculate percentile
     */
    private function percentile($array, $percentile)
    {
        sort($array);
        $index = ceil(count($array) * $percentile / 100) - 1;
        return $array[$index] ?? 0;
    }

    /**
     * Log performance metrics
     */
    public function logMetrics()
    {
        $metrics = $this->getMetrics();
        
        Log::info('Real-time performance metrics', $metrics);
        
        return $metrics;
    }
}
```

## 5. Optimization Configuration

### 5.1 Performance Configuration

**File**: `config/realtime.php`
```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Real-time Performance Configuration
    |--------------------------------------------------------------------------
    */

    'connection_pool' => [
        'max_connections_per_user' => env('MAX_CONNECTIONS_PER_USER', 3),
        'connection_timeout' => env('CONNECTION_TIMEOUT', 3600),
        'heartbeat_interval' => env('HEARTBEAT_INTERVAL', 30),
    ],

    'event_batching' => [
        'batch_size' => env('EVENT_BATCH_SIZE', 10),
        'batch_timeout' => env('EVENT_BATCH_TIMEOUT', 5),
        'max_batch_delay' => env('MAX_BATCH_DELAY', 10),
    ],

    'caching' => [
        'order_cache_ttl' => env('ORDER_CACHE_TTL', 3600),
        'driver_location_cache_ttl' => env('DRIVER_LOCATION_CACHE_TTL', 300),
        'nearby_drivers_cache_ttl' => env('NEARBY_DRIVERS_CACHE_TTL', 60),
        'notifications_cache_ttl' => env('NOTIFICATIONS_CACHE_TTL', 1800),
    ],

    'monitoring' => [
        'metrics_retention' => env('METRICS_RETENTION', 86400),
        'alert_thresholds' => [
            'event_processing_time' => env('EVENT_PROCESSING_THRESHOLD', 100),
            'connection_time' => env('CONNECTION_TIME_THRESHOLD', 1000),
            'event_delivery_time' => env('EVENT_DELIVERY_THRESHOLD', 1000),
        ],
    ],

    'fallback' => [
        'enable_polling' => env('ENABLE_POLLING_FALLBACK', true),
        'polling_interval' => env('POLLING_INTERVAL', 5000),
        'max_polling_attempts' => env('MAX_POLLING_ATTEMPTS', 10),
    ],
];
```

## 6. Scheduled Tasks

### 6.1 Performance Monitoring Schedule

**File**: `app/Console/Kernel.php` (add to schedule method)
```php
// WebSocket connection monitoring
$schedule->command('websocket:monitor')->everyMinute();

// Event batch processing
$schedule->command('events:process-batches')->everyMinute();

// Performance metrics logging
$schedule->call(function () {
    $monitor = new \App\Services\PerformanceMonitor();
    $monitor->logMetrics();
})->everyFiveMinutes();

// Cache cleanup
$schedule->call(function () {
    $cache = new \App\Services\RealTimeCache();
    $cache->invalidatePattern('temp:*');
})->hourly();
```

This performance optimization implementation ensures high scalability and reliability for the real-time features while maintaining optimal performance metrics. 