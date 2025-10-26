# Analytics and Reporting: Phase 3 Implementation

## Overview
This document outlines the implementation of analytics and reporting system for push notifications, including delivery analytics, engagement tracking, A/B testing, and performance monitoring.

## 1. Notification Analytics Service

### 1.1 Analytics Service

**File**: `app/Services/NotificationAnalyticsService.php`
```php
<?php

namespace App\Services;

use App\Models\NotificationHistory;
use App\Models\PushToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class NotificationAnalyticsService
{
    private $cache;

    public function __construct()
    {
        $this->cache = Cache::store('redis');
    }

    /**
     * Get delivery analytics
     */
    public function getDeliveryAnalytics($startDate = null, $endDate = null, $groupBy = 'day')
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $cacheKey = "delivery_analytics:{$startDate->format('Y-m-d')}:{$endDate->format('Y-m-d')}:{$groupBy}";
        
        return $this->cache->remember($cacheKey, 3600, function () use ($startDate, $endDate, $groupBy) {
            return $this->calculateDeliveryAnalytics($startDate, $endDate, $groupBy);
        });
    }

    /**
     * Calculate delivery analytics
     */
    private function calculateDeliveryAnalytics($startDate, $endDate, $groupBy)
    {
        $query = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate]);

        switch ($groupBy) {
            case 'hour':
                $query->selectRaw('
                    DATE_FORMAT(sent_at, "%Y-%m-%d %H:00:00") as period,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN delivery_status = "failed" THEN 1 ELSE 0 END) as failed,
                    platform
                ')->groupBy('period', 'platform');
                break;
                
            case 'day':
                $query->selectRaw('
                    DATE(sent_at) as period,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN delivery_status = "failed" THEN 1 ELSE 0 END) as failed,
                    platform
                ')->groupBy('period', 'platform');
                break;
                
            case 'week':
                $query->selectRaw('
                    YEARWEEK(sent_at) as period,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN delivery_status = "failed" THEN 1 ELSE 0 END) as failed,
                    platform
                ')->groupBy('period', 'platform');
                break;
                
            case 'month':
                $query->selectRaw('
                    DATE_FORMAT(sent_at, "%Y-%m") as period,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN delivery_status = "failed" THEN 1 ELSE 0 END) as failed,
                    platform
                ')->groupBy('period', 'platform');
                break;
        }

        $results = $query->get();

        // Calculate percentages
        foreach ($results as $result) {
            $result->success_rate = $result->total_sent > 0 
                ? round(($result->successful / $result->total_sent) * 100, 2)
                : 0;
            $result->failure_rate = $result->total_sent > 0 
                ? round(($result->failed / $result->total_sent) * 100, 2)
                : 0;
        }

        return $results;
    }

    /**
     * Get engagement analytics
     */
    public function getEngagementAnalytics($startDate = null, $endDate = null, $groupBy = 'day')
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $cacheKey = "engagement_analytics:{$startDate->format('Y-m-d')}:{$endDate->format('Y-m-d')}:{$groupBy}";
        
        return $this->cache->remember($cacheKey, 3600, function () use ($startDate, $endDate, $groupBy) {
            return $this->calculateEngagementAnalytics($startDate, $endDate, $groupBy);
        });
    }

    /**
     * Calculate engagement analytics
     */
    private function calculateEngagementAnalytics($startDate, $endDate, $groupBy)
    {
        $query = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate]);

        switch ($groupBy) {
            case 'day':
                $query->selectRaw('
                    DATE(sent_at) as period,
                    COUNT(*) as total_sent,
                    SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
                    SUM(CASE WHEN action IS NOT NULL THEN 1 ELSE 0 END) as action_taken,
                    platform,
                    notification_type
                ')->groupBy('period', 'platform', 'notification_type');
                break;
        }

        $results = $query->get();

        // Calculate engagement rates
        foreach ($results as $result) {
            $result->open_rate = $result->total_sent > 0 
                ? round(($result->opened / $result->total_sent) * 100, 2)
                : 0;
            $result->action_rate = $result->total_sent > 0 
                ? round(($result->action_taken / $result->total_sent) * 100, 2)
                : 0;
        }

        return $results;
    }

    /**
     * Get user engagement analytics
     */
    public function getUserEngagementAnalytics($userId, $startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $notifications = NotificationHistory::where('user_id', $userId)
            ->whereBetween('sent_at', [$startDate, $endDate])
            ->get();

        $totalSent = $notifications->count();
        $totalOpened = $notifications->whereNotNull('opened_at')->count();
        $totalAction = $notifications->whereNotNull('action')->count();

        return [
            'total_sent' => $totalSent,
            'total_opened' => $totalOpened,
            'total_action' => $totalAction,
            'open_rate' => $totalSent > 0 ? round(($totalOpened / $totalSent) * 100, 2) : 0,
            'action_rate' => $totalSent > 0 ? round(($totalAction / $totalSent) * 100, 2) : 0,
            'engagement_score' => $this->calculateEngagementScore($notifications),
        ];
    }

    /**
     * Calculate engagement score
     */
    private function calculateEngagementScore($notifications)
    {
        if ($notifications->isEmpty()) {
            return 0;
        }

        $score = 0;
        $total = $notifications->count();

        foreach ($notifications as $notification) {
            if ($notification->opened_at) {
                $score += 1;
            }
            if ($notification->action) {
                $score += 2;
            }
        }

        return round(($score / ($total * 3)) * 100, 2);
    }

    /**
     * Get platform analytics
     */
    public function getPlatformAnalytics($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $cacheKey = "platform_analytics:{$startDate->format('Y-m-d')}:{$endDate->format('Y-m-d')}";
        
        return $this->cache->remember($cacheKey, 3600, function () use ($startDate, $endDate) {
            return $this->calculatePlatformAnalytics($startDate, $endDate);
        });
    }

    /**
     * Calculate platform analytics
     */
    private function calculatePlatformAnalytics($startDate, $endDate)
    {
        $results = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate])
            ->selectRaw('
                platform,
                COUNT(*) as total_sent,
                SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
                SUM(CASE WHEN action IS NOT NULL THEN 1 ELSE 0 END) as action_taken
            ')
            ->groupBy('platform')
            ->get();

        foreach ($results as $result) {
            $result->delivery_rate = $result->total_sent > 0 
                ? round(($result->successful / $result->total_sent) * 100, 2)
                : 0;
            $result->open_rate = $result->total_sent > 0 
                ? round(($result->opened / $result->total_sent) * 100, 2)
                : 0;
            $result->action_rate = $result->total_sent > 0 
                ? round(($result->action_taken / $result->total_sent) * 100, 2)
                : 0;
        }

        return $results;
    }

    /**
     * Get notification type analytics
     */
    public function getNotificationTypeAnalytics($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(30);
        $endDate = $endDate ?? now();

        $results = NotificationHistory::whereBetween('sent_at', [$startDate, $endDate])
            ->selectRaw('
                notification_type,
                COUNT(*) as total_sent,
                SUM(CASE WHEN delivery_status = "sent" THEN 1 ELSE 0 END) as successful,
                SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
                SUM(CASE WHEN action IS NOT NULL THEN 1 ELSE 0 END) as action_taken
            ')
            ->groupBy('notification_type')
            ->get();

        foreach ($results as $result) {
            $result->delivery_rate = $result->total_sent > 0 
                ? round(($result->successful / $result->total_sent) * 100, 2)
                : 0;
            $result->open_rate = $result->total_sent > 0 
                ? round(($result->opened / $result->total_sent) * 100, 2)
                : 0;
            $result->action_rate = $result->total_sent > 0 
                ? round(($result->action_taken / $result->total_sent) * 100, 2)
                : 0;
        }

        return $results;
    }
}
```

## 2. A/B Testing System

### 2.1 A/B Testing Service

**File**: `app/Services/ABTestingService.php`
```php
<?php

namespace App\Services;

use App\Models\ABTest;
use App\Models\ABTestVariant;
use App\Models\ABTestResult;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ABTestingService
{
    private $cache;

    public function __construct()
    {
        $this->cache = Cache::store('redis');
    }

    /**
     * Create A/B test
     */
    public function createTest($name, $description, $variants, $targetAudience = null)
    {
        try {
            $test = ABTest::create([
                'name' => $name,
                'description' => $description,
                'target_audience' => $targetAudience,
                'status' => 'active',
                'start_date' => now(),
            ]);

            foreach ($variants as $index => $variant) {
                ABTestVariant::create([
                    'ab_test_id' => $test->id,
                    'name' => $variant['name'],
                    'title' => $variant['title'],
                    'body' => $variant['body'],
                    'data' => $variant['data'] ?? [],
                    'weight' => $variant['weight'] ?? 1,
                    'is_control' => $index === 0,
                ]);
            }

            return $test;

        } catch (\Exception $e) {
            throw new \Exception("Failed to create A/B test: " . $e->getMessage());
        }
    }

    /**
     * Get variant for user
     */
    public function getVariantForUser($testId, $userId)
    {
        $cacheKey = "ab_test:{$testId}:user:{$userId}";
        
        // Check if user already has a variant assigned
        $assignedVariant = $this->cache->get($cacheKey);
        if ($assignedVariant) {
            return $assignedVariant;
        }

        // Get test and variants
        $test = ABTest::with('variants')->find($testId);
        if (!$test || $test->status !== 'active') {
            return null;
        }

        // Assign variant based on weights
        $variant = $this->assignVariant($test->variants, $userId);
        
        // Cache the assignment
        $this->cache->put($cacheKey, $variant, 86400); // 24 hours

        return $variant;
    }

    /**
     * Assign variant based on weights
     */
    private function assignVariant($variants, $userId)
    {
        $totalWeight = $variants->sum('weight');
        $random = crc32($userId . time()) % $totalWeight;
        
        $currentWeight = 0;
        foreach ($variants as $variant) {
            $currentWeight += $variant->weight;
            if ($random < $currentWeight) {
                return $variant;
            }
        }

        return $variants->first();
    }

    /**
     * Track A/B test result
     */
    public function trackResult($testId, $variantId, $userId, $action, $data = [])
    {
        try {
            ABTestResult::create([
                'ab_test_id' => $testId,
                'variant_id' => $variantId,
                'user_id' => $userId,
                'action' => $action,
                'data' => $data,
                'timestamp' => now(),
            ]);

            return true;

        } catch (\Exception $e) {
            throw new \Exception("Failed to track A/B test result: " . $e->getMessage());
        }
    }

    /**
     * Get A/B test results
     */
    public function getTestResults($testId)
    {
        $test = ABTest::with(['variants.results'])->find($testId);
        if (!$test) {
            return null;
        }

        $results = [];
        foreach ($test->variants as $variant) {
            $totalSent = $variant->results->where('action', 'sent')->count();
            $totalOpened = $variant->results->where('action', 'opened')->count();
            $totalAction = $variant->results->where('action', 'action_taken')->count();

            $results[] = [
                'variant' => $variant,
                'total_sent' => $totalSent,
                'total_opened' => $totalOpened,
                'total_action' => $totalAction,
                'open_rate' => $totalSent > 0 ? round(($totalOpened / $totalSent) * 100, 2) : 0,
                'action_rate' => $totalSent > 0 ? round(($totalAction / $totalSent) * 100, 2) : 0,
            ];
        }

        return $results;
    }

    /**
     * Determine winning variant
     */
    public function determineWinner($testId, $confidenceLevel = 0.95)
    {
        $results = $this->getTestResults($testId);
        if (!$results || count($results) < 2) {
            return null;
        }

        // Simple statistical test (can be enhanced with more sophisticated methods)
        $control = $results[0];
        $bestVariant = null;
        $bestRate = 0;

        foreach ($results as $result) {
            if ($result['action_rate'] > $bestRate) {
                $bestRate = $result['action_rate'];
                $bestVariant = $result['variant'];
            }
        }

        // Check if the difference is statistically significant
        if ($this->isStatisticallySignificant($results, $confidenceLevel)) {
            return $bestVariant;
        }

        return null;
    }

    /**
     * Check statistical significance
     */
    private function isStatisticallySignificant($results, $confidenceLevel)
    {
        // Simplified statistical significance test
        // In production, use proper statistical methods like chi-square test
        
        $control = $results[0];
        $maxDifference = 0;

        for ($i = 1; $i < count($results); $i++) {
            $difference = abs($results[$i]['action_rate'] - $control['action_rate']);
            if ($difference > $maxDifference) {
                $maxDifference = $difference;
            }
        }

        // Simple threshold-based significance
        return $maxDifference > 5; // 5% difference threshold
    }

    /**
     * Stop A/B test
     */
    public function stopTest($testId)
    {
        $test = ABTest::find($testId);
        if ($test) {
            $test->update([
                'status' => 'completed',
                'end_date' => now(),
            ]);
        }
    }
}
```

## 3. Performance Monitoring

### 3.1 Performance Monitor

**File**: `app/Services/NotificationPerformanceMonitor.php`
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class NotificationPerformanceMonitor
{
    private $cache;
    private $metrics = [];

    public function __construct()
    {
        $this->cache = Cache::store('redis');
    }

    /**
     * Record performance metric
     */
    public function recordMetric($metric, $value, $tags = [])
    {
        $timestamp = now()->timestamp;
        $key = "performance:{$metric}:{$timestamp}";
        
        $data = [
            'value' => $value,
            'tags' => $tags,
            'timestamp' => $timestamp,
        ];

        $this->cache->put($key, $data, 86400); // 24 hours
    }

    /**
     * Record delivery time
     */
    public function recordDeliveryTime($platform, $deliveryTime)
    {
        $this->recordMetric('delivery_time', $deliveryTime, ['platform' => $platform]);
    }

    /**
     * Record queue processing time
     */
    public function recordQueueProcessingTime($processingTime)
    {
        $this->recordMetric('queue_processing_time', $processingTime);
    }

    /**
     * Record error rate
     */
    public function recordErrorRate($platform, $errorRate)
    {
        $this->recordMetric('error_rate', $errorRate, ['platform' => $platform]);
    }

    /**
     * Get performance metrics
     */
    public function getMetrics($metric, $startTime = null, $endTime = null, $tags = [])
    {
        $startTime = $startTime ?? now()->subHour();
        $endTime = $endTime ?? now();

        $metrics = [];
        $current = $startTime->copy();

        while ($current <= $endTime) {
            $key = "performance:{$metric}:{$current->timestamp}";
            $data = $this->cache->get($key);
            
            if ($data && $this->matchesTags($data['tags'], $tags)) {
                $metrics[] = $data;
            }
            
            $current->addMinute();
        }

        return $metrics;
    }

    /**
     * Get aggregated metrics
     */
    public function getAggregatedMetrics($metric, $startTime = null, $endTime = null, $tags = [])
    {
        $metrics = $this->getMetrics($metric, $startTime, $endTime, $tags);
        
        if (empty($metrics)) {
            return [
                'count' => 0,
                'average' => 0,
                'min' => 0,
                'max' => 0,
                'p95' => 0,
            ];
        }

        $values = array_column($metrics, 'value');
        
        return [
            'count' => count($values),
            'average' => array_sum($values) / count($values),
            'min' => min($values),
            'max' => max($values),
            'p95' => $this->percentile($values, 95),
        ];
    }

    /**
     * Get system health
     */
    public function getSystemHealth()
    {
        $health = [
            'delivery_time' => $this->getAggregatedMetrics('delivery_time', now()->subHour()),
            'queue_processing_time' => $this->getAggregatedMetrics('queue_processing_time', now()->subHour()),
            'error_rate' => $this->getAggregatedMetrics('error_rate', now()->subHour()),
            'queue_size' => $this->getQueueSize(),
            'active_connections' => $this->getActiveConnections(),
        ];

        // Determine overall health status
        $health['status'] = $this->determineHealthStatus($health);

        return $health;
    }

    /**
     * Determine health status
     */
    private function determineHealthStatus($health)
    {
        $issues = [];

        // Check delivery time
        if ($health['delivery_time']['average'] > 30) {
            $issues[] = 'High delivery time';
        }

        // Check error rate
        if ($health['error_rate']['average'] > 5) {
            $issues[] = 'High error rate';
        }

        // Check queue size
        if ($health['queue_size'] > 1000) {
            $issues[] = 'Large queue size';
        }

        if (empty($issues)) {
            return 'healthy';
        } elseif (count($issues) <= 2) {
            return 'warning';
        } else {
            return 'critical';
        }
    }

    /**
     * Get queue size
     */
    private function getQueueSize()
    {
        return DB::table('jobs')->count();
    }

    /**
     * Get active connections
     */
    private function getActiveConnections()
    {
        return $this->cache->get('active_connections', 0);
    }

    /**
     * Check if tags match
     */
    private function matchesTags($dataTags, $queryTags)
    {
        foreach ($queryTags as $key => $value) {
            if (!isset($dataTags[$key]) || $dataTags[$key] !== $value) {
                return false;
            }
        }
        return true;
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
     * Generate performance report
     */
    public function generateReport($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? now()->subDays(7);
        $endDate = $endDate ?? now();

        $report = [
            'period' => [
                'start' => $startDate->toISOString(),
                'end' => $endDate->toISOString(),
            ],
            'delivery_metrics' => [
                'ios' => $this->getAggregatedMetrics('delivery_time', $startDate, $endDate, ['platform' => 'ios']),
                'android' => $this->getAggregatedMetrics('delivery_time', $startDate, $endDate, ['platform' => 'android']),
                'web' => $this->getAggregatedMetrics('delivery_time', $startDate, $endDate, ['platform' => 'web']),
            ],
            'error_metrics' => [
                'ios' => $this->getAggregatedMetrics('error_rate', $startDate, $endDate, ['platform' => 'ios']),
                'android' => $this->getAggregatedMetrics('error_rate', $startDate, $endDate, ['platform' => 'android']),
                'web' => $this->getAggregatedMetrics('error_rate', $startDate, $endDate, ['platform' => 'web']),
            ],
            'queue_metrics' => $this->getAggregatedMetrics('queue_processing_time', $startDate, $endDate),
            'system_health' => $this->getSystemHealth(),
        ];

        return $report;
    }
}
```

## 4. Analytics Dashboard Controller

### 4.1 Analytics Controller

**File**: `app/Http/Controllers/NotificationAnalyticsController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Services\NotificationAnalyticsService;
use App\Services\ABTestingService;
use App\Services\NotificationPerformanceMonitor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationAnalyticsController extends Controller
{
    private $analyticsService;
    private $abTestingService;
    private $performanceMonitor;

    public function __construct()
    {
        $this->analyticsService = new NotificationAnalyticsService();
        $this->abTestingService = new ABTestingService();
        $this->performanceMonitor = new NotificationPerformanceMonitor();
    }

    /**
     * Get delivery analytics
     */
    public function getDeliveryAnalytics(Request $request)
    {
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;
        $groupBy = $request->input('group_by', 'day');

        $analytics = $this->analyticsService->getDeliveryAnalytics($startDate, $endDate, $groupBy);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    /**
     * Get engagement analytics
     */
    public function getEngagementAnalytics(Request $request)
    {
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;
        $groupBy = $request->input('group_by', 'day');

        $analytics = $this->analyticsService->getEngagementAnalytics($startDate, $endDate, $groupBy);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    /**
     * Get platform analytics
     */
    public function getPlatformAnalytics(Request $request)
    {
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;

        $analytics = $this->analyticsService->getPlatformAnalytics($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    /**
     * Get notification type analytics
     */
    public function getNotificationTypeAnalytics(Request $request)
    {
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;

        $analytics = $this->analyticsService->getNotificationTypeAnalytics($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => $analytics,
        ]);
    }

    /**
     * Get A/B test results
     */
    public function getABTestResults(Request $request, $testId)
    {
        $results = $this->abTestingService->getTestResults($testId);

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Create A/B test
     */
    public function createABTest(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'description' => 'required|string',
            'variants' => 'required|array|min:2',
            'variants.*.name' => 'required|string',
            'variants.*.title' => 'required|string',
            'variants.*.body' => 'required|string',
            'variants.*.weight' => 'integer|min:1',
        ]);

        $test = $this->abTestingService->createTest(
            $request->input('name'),
            $request->input('description'),
            $request->input('variants'),
            $request->input('target_audience')
        );

        return response()->json([
            'success' => true,
            'data' => $test,
        ]);
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(Request $request)
    {
        $metric = $request->input('metric', 'delivery_time');
        $startTime = $request->input('start_time') ? Carbon::parse($request->input('start_time')) : null;
        $endTime = $request->input('end_time') ? Carbon::parse($request->input('end_time')) : null;
        $tags = $request->input('tags', []);

        $metrics = $this->performanceMonitor->getAggregatedMetrics($metric, $startTime, $endTime, $tags);

        return response()->json([
            'success' => true,
            'data' => $metrics,
        ]);
    }

    /**
     * Get system health
     */
    public function getSystemHealth()
    {
        $health = $this->performanceMonitor->getSystemHealth();

        return response()->json([
            'success' => true,
            'data' => $health,
        ]);
    }

    /**
     * Generate performance report
     */
    public function generateReport(Request $request)
    {
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : null;
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : null;

        $report = $this->performanceMonitor->generateReport($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }
}
```

This analytics and reporting system provides comprehensive insights into push notification performance, user engagement, A/B testing capabilities, and system health monitoring. 