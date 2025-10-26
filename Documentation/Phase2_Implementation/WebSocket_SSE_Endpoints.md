# WebSocket/SSE Endpoints: Phase 2 Implementation

## Overview
This document outlines the implementation of WebSocket and Server-Sent Events (SSE) endpoints to provide real-time communication alternatives to Firebase real-time features.

## 1. WebSocket Endpoints Implementation

### 1.1 Real-time Controller

**File**: `app/Http/Controllers/RealTimeController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Models\OrderTracking;
use App\Models\DriverLocation;
use App\Models\RealTimeEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RealTimeController extends Controller
{
    /**
     * Get order updates via WebSocket/SSE
     */
    public function orderUpdates(Request $request, $orderId)
    {
        // Verify user has access to this order
        $order = OrderTracking::where('order_id', $orderId)
            ->where(function($query) {
                $query->where('customer_id', Auth::id())
                      ->orWhere('driver_id', Auth::id())
                      ->orWhere('vendor_id', Auth::id());
            })->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found or access denied'], 404);
        }

        // Return order data for WebSocket connection
        return response()->json([
            'order' => $order,
            'channel' => 'order.' . $orderId,
            'events' => [
                'order.status.updated',
                'order.assigned',
                'driver.location.updated',
            ]
        ]);
    }

    /**
     * Get driver location updates
     */
    public function driverLocation(Request $request, $driverId)
    {
        // Verify user has access to driver location
        if (Auth::id() != $driverId) {
            $order = OrderTracking::where('driver_id', $driverId)
                ->where('customer_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if (!$order) {
                return response()->json(['error' => 'Access denied'], 403);
            }
        }

        $driverLocation = DriverLocation::where('driver_id', $driverId)->first();

        return response()->json([
            'driver_location' => $driverLocation,
            'channel' => 'driver.location.' . $driverId,
            'events' => [
                'driver.location.updated',
            ]
        ]);
    }

    /**
     * Get user notifications stream
     */
    public function userNotifications(Request $request)
    {
        $userId = Auth::id();

        return response()->json([
            'user_id' => $userId,
            'channel' => 'user.' . $userId,
            'events' => [
                'notification.sent',
                'order.status.updated',
                'order.assigned',
            ]
        ]);
    }

    /**
     * Get nearby drivers
     */
    public function nearbyDrivers(Request $request)
    {
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $radius = $request->input('radius', 50); // km
        $serviceType = $request->input('service_type', 'delivery');

        if (!$latitude || !$longitude) {
            return response()->json(['error' => 'Latitude and longitude required'], 400);
        }

        $drivers = DriverLocation::select('driver_locations.*', 'users.name', 'users.email')
            ->join('users', 'users.id', '=', 'driver_locations.driver_id')
            ->where('is_online', true)
            ->where('is_available', true)
            ->where('service_type', $serviceType)
            ->whereRaw('
                (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + sin(radians(?)) * 
                sin(radians(latitude)))) <= ?
            ', [$latitude, $longitude, $latitude, $radius])
            ->orderByRaw('
                (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + sin(radians(?)) * 
                sin(radians(latitude))))
            ', [$latitude, $longitude, $latitude])
            ->limit(10)
            ->get();

        return response()->json([
            'drivers' => $drivers,
            'search_params' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'radius' => $radius,
                'service_type' => $serviceType,
            ]
        ]);
    }

    /**
     * Update driver location
     */
    public function updateDriverLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'order_id' => 'nullable|string',
        ]);

        $driverId = Auth::id();
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $orderId = $request->input('order_id');

        // Update driver location
        DriverLocation::updateOrCreate(
            ['driver_id' => $driverId],
            [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'location' => DB::raw("POINT({$longitude}, {$latitude})"),
                'current_order_id' => $orderId,
                'last_location_update' => now(),
            ]
        );

        // Broadcast location update
        event(new \App\Events\DriverLocationUpdated($driverId, $latitude, $longitude, $orderId));

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully',
            'location' => [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'timestamp' => now()->toISOString(),
            ]
        ]);
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(Request $request, $orderId)
    {
        $request->validate([
            'status' => 'required|string|in:pending,accepted,preparing,ready,assigned,picked_up,in_transit,delivered,cancelled,failed',
            'driver_id' => 'nullable|exists:users,id',
            'data' => 'nullable|array',
        ]);

        $order = OrderTracking::where('order_id', $orderId)->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        // Verify user has permission to update this order
        if (!in_array(Auth::id(), [$order->customer_id, $order->driver_id, $order->vendor_id])) {
            return response()->json(['error' => 'Access denied'], 403);
        }

        $oldStatus = $order->status;
        $newStatus = $request->input('status');
        $driverId = $request->input('driver_id');
        $data = $request->input('data', []);

        // Update order
        $order->update([
            'status' => $newStatus,
            'driver_id' => $driverId,
            'last_status_update' => now(),
        ]);

        // Broadcast status update
        event(new \App\Events\OrderStatusUpdated(
            $orderId,
            $newStatus,
            $driverId,
            $order->customer_id,
            $order->vendor_id,
            $data
        ));

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'order' => [
                'order_id' => $orderId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'driver_id' => $driverId,
                'timestamp' => now()->toISOString(),
            ]
        ]);
    }
}
```

## 2. Server-Sent Events (SSE) Implementation

### 2.1 SSE Controller

**File**: `app/Http/Controllers/SSEController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Models\OrderTracking;
use App\Models\RealTimeEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SSEController extends Controller
{
    /**
     * Order updates SSE stream
     */
    public function orderUpdatesStream(Request $request, $orderId)
    {
        // Verify user has access to this order
        $order = OrderTracking::where('order_id', $orderId)
            ->where(function($query) {
                $query->where('customer_id', Auth::id())
                      ->orWhere('driver_id', Auth::id())
                      ->orWhere('vendor_id', Auth::id());
            })->first();

        if (!$order) {
            return response('Order not found or access denied', 404);
        }

        return response()->stream(function () use ($orderId) {
            $lastEventId = 0;
            
            while (true) {
                // Check for new events
                $events = RealTimeEvent::where('order_id', $orderId)
                    ->where('id', '>', $lastEventId)
                    ->where('is_processed', true)
                    ->orderBy('id', 'asc')
                    ->limit(10)
                    ->get();

                foreach ($events as $event) {
                    $lastEventId = $event->id;
                    
                    echo "id: {$event->id}\n";
                    echo "event: {$event->event_type}\n";
                    echo "data: " . json_encode($event->event_data) . "\n\n";
                }

                // Check for order status updates
                $orderUpdates = OrderTracking::where('order_id', $orderId)
                    ->where('updated_at', '>', now()->subSeconds(5))
                    ->first();

                if ($orderUpdates) {
                    echo "id: order_" . time() . "\n";
                    echo "event: order.status.updated\n";
                    echo "data: " . json_encode([
                        'order_id' => $orderId,
                        'status' => $orderUpdates->status,
                        'driver_id' => $orderUpdates->driver_id,
                        'timestamp' => $orderUpdates->updated_at->toISOString(),
                    ]) . "\n\n";
                }

                ob_flush();
                flush();
                sleep(2);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Driver location SSE stream
     */
    public function driverLocationStream(Request $request, $driverId)
    {
        // Verify user has access to driver location
        if (Auth::id() != $driverId) {
            $order = OrderTracking::where('driver_id', $driverId)
                ->where('customer_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if (!$order) {
                return response('Access denied', 403);
            }
        }

        return response()->stream(function () use ($driverId) {
            $lastLocationUpdate = null;
            
            while (true) {
                // Check for location updates
                $location = DB::table('driver_locations')
                    ->where('driver_id', $driverId)
                    ->where('last_location_update', '>', $lastLocationUpdate ?? now()->subMinutes(5))
                    ->first();

                if ($location) {
                    $lastLocationUpdate = $location->last_location_update;
                    
                    echo "id: location_" . time() . "\n";
                    echo "event: driver.location.updated\n";
                    echo "data: " . json_encode([
                        'driver_id' => $driverId,
                        'latitude' => $location->latitude,
                        'longitude' => $location->longitude,
                        'timestamp' => $location->last_location_update,
                    ]) . "\n\n";
                }

                ob_flush();
                flush();
                sleep(3);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * User notifications SSE stream
     */
    public function userNotificationsStream(Request $request)
    {
        $userId = Auth::id();

        return response()->stream(function () use ($userId) {
            $lastEventId = 0;
            
            while (true) {
                // Check for new notifications
                $events = RealTimeEvent::where('user_id', $userId)
                    ->where('id', '>', $lastEventId)
                    ->where('is_processed', true)
                    ->orderBy('id', 'asc')
                    ->limit(10)
                    ->get();

                foreach ($events as $event) {
                    $lastEventId = $event->id;
                    
                    echo "id: {$event->id}\n";
                    echo "event: {$event->event_type}\n";
                    echo "data: " . json_encode($event->event_data) . "\n\n";
                }

                ob_flush();
                flush();
                sleep(5);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
```

## 3. Authentication Middleware

### 3.1 WebSocket Authentication

**File**: `app/Http/Middleware/WebSocketAuthentication.php`
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class WebSocketAuthentication
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('Authorization');
        
        if (!$token) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Remove 'Bearer ' prefix
        $token = str_replace('Bearer ', '', $token);

        // Find token in database
        $accessToken = PersonalAccessToken::findToken($token);
        
        if (!$accessToken) {
            return response()->json(['error' => 'Invalid token'], 401);
        }

        // Get user from token
        $user = $accessToken->tokenable;
        
        if (!$user) {
            return response()->json(['error' => 'User not found'], 401);
        }

        // Authenticate user
        Auth::login($user);

        return $next($request);
    }
}
```

## 4. Routes Configuration

### 4.1 WebSocket Routes

**File**: `routes/api.php`
```php
<?php

use App\Http\Controllers\RealTimeController;
use App\Http\Controllers\SSEController;
use Illuminate\Support\Facades\Route;

// WebSocket/Real-time endpoints
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Order updates
    Route::get('/orders/{orderId}/updates', [RealTimeController::class, 'orderUpdates']);
    Route::patch('/orders/{orderId}/status', [RealTimeController::class, 'updateOrderStatus']);
    
    // Driver location
    Route::get('/drivers/{driverId}/location', [RealTimeController::class, 'driverLocation']);
    Route::post('/drivers/location', [RealTimeController::class, 'updateDriverLocation']);
    
    // User notifications
    Route::get('/user/notifications', [RealTimeController::class, 'userNotifications']);
    
    // Nearby drivers
    Route::get('/drivers/nearby', [RealTimeController::class, 'nearbyDrivers']);
});

// SSE endpoints (streaming responses)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/sse/orders/{orderId}/updates', [SSEController::class, 'orderUpdatesStream']);
    Route::get('/sse/drivers/{driverId}/location', [SSEController::class, 'driverLocationStream']);
    Route::get('/sse/user/notifications', [SSEController::class, 'userNotificationsStream']);
});
```

## 5. Frontend Integration

### 5.1 JavaScript SSE Client

**File**: `resources/js/sse-client.js`
```javascript
class SSEClient {
    constructor() {
        this.connections = new Map();
        this.reconnectAttempts = new Map();
        this.maxReconnectAttempts = 5;
    }

    /**
     * Connect to order updates stream
     */
    connectToOrderUpdates(orderId, callbacks = {}) {
        const url = `/api/sse/orders/${orderId}/updates`;
        const eventSource = new EventSource(url, {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('auth_token'),
            }
        });

        eventSource.onopen = () => {
            console.log('SSE connection opened for order:', orderId);
            if (callbacks.onOpen) callbacks.onOpen();
        };

        eventSource.onmessage = (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onMessage) callbacks.onMessage(data);
        };

        eventSource.addEventListener('order.status.updated', (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onStatusUpdate) callbacks.onStatusUpdate(data);
        });

        eventSource.addEventListener('driver.location.updated', (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onLocationUpdate) callbacks.onLocationUpdate(data);
        });

        eventSource.onerror = (error) => {
            console.error('SSE connection error:', error);
            if (callbacks.onError) callbacks.onError(error);
            this.handleReconnect(url, callbacks);
        };

        this.connections.set(`order_${orderId}`, eventSource);
    }

    /**
     * Connect to driver location stream
     */
    connectToDriverLocation(driverId, callbacks = {}) {
        const url = `/api/sse/drivers/${driverId}/location`;
        const eventSource = new EventSource(url, {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('auth_token'),
            }
        });

        eventSource.onopen = () => {
            console.log('SSE connection opened for driver:', driverId);
            if (callbacks.onOpen) callbacks.onOpen();
        };

        eventSource.addEventListener('driver.location.updated', (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onLocationUpdate) callbacks.onLocationUpdate(data);
        });

        eventSource.onerror = (error) => {
            console.error('SSE connection error:', error);
            if (callbacks.onError) callbacks.onError(error);
            this.handleReconnect(url, callbacks);
        };

        this.connections.set(`driver_${driverId}`, eventSource);
    }

    /**
     * Connect to user notifications stream
     */
    connectToUserNotifications(callbacks = {}) {
        const url = '/api/sse/user/notifications';
        const eventSource = new EventSource(url, {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('auth_token'),
            }
        });

        eventSource.onopen = () => {
            console.log('SSE connection opened for notifications');
            if (callbacks.onOpen) callbacks.onOpen();
        };

        eventSource.addEventListener('notification.sent', (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onNotification) callbacks.onNotification(data);
        });

        eventSource.addEventListener('order.status.updated', (event) => {
            const data = JSON.parse(event.data);
            if (callbacks.onOrderUpdate) callbacks.onOrderUpdate(data);
        });

        eventSource.onerror = (error) => {
            console.error('SSE connection error:', error);
            if (callbacks.onError) callbacks.onError(error);
            this.handleReconnect(url, callbacks);
        };

        this.connections.set('notifications', eventSource);
    }

    /**
     * Handle reconnection logic
     */
    handleReconnect(url, callbacks) {
        const key = this.getConnectionKey(url);
        const attempts = this.reconnectAttempts.get(key) || 0;

        if (attempts < this.maxReconnectAttempts) {
            this.reconnectAttempts.set(key, attempts + 1);
            
            setTimeout(() => {
                console.log(`Attempting to reconnect (${attempts + 1}/${this.maxReconnectAttempts})`);
                this.reconnect(url, callbacks);
            }, Math.pow(2, attempts) * 1000); // Exponential backoff
        } else {
            console.error('Max reconnection attempts reached');
            if (callbacks.onMaxReconnectAttempts) callbacks.onMaxReconnectAttempts();
        }
    }

    /**
     * Reconnect to SSE stream
     */
    reconnect(url, callbacks) {
        this.disconnect(url);
        
        if (url.includes('/orders/')) {
            const orderId = url.split('/orders/')[1].split('/')[0];
            this.connectToOrderUpdates(orderId, callbacks);
        } else if (url.includes('/drivers/')) {
            const driverId = url.split('/drivers/')[1].split('/')[0];
            this.connectToDriverLocation(driverId, callbacks);
        } else if (url.includes('/notifications')) {
            this.connectToUserNotifications(callbacks);
        }
    }

    /**
     * Disconnect from SSE stream
     */
    disconnect(url) {
        const key = this.getConnectionKey(url);
        const connection = this.connections.get(key);
        
        if (connection) {
            connection.close();
            this.connections.delete(key);
            this.reconnectAttempts.delete(key);
        }
    }

    /**
     * Get connection key from URL
     */
    getConnectionKey(url) {
        if (url.includes('/orders/')) {
            const orderId = url.split('/orders/')[1].split('/')[0];
            return `order_${orderId}`;
        } else if (url.includes('/drivers/')) {
            const driverId = url.split('/drivers/')[1].split('/')[0];
            return `driver_${driverId}`;
        } else if (url.includes('/notifications')) {
            return 'notifications';
        }
        return url;
    }

    /**
     * Disconnect all connections
     */
    disconnectAll() {
        this.connections.forEach((connection, key) => {
            connection.close();
        });
        this.connections.clear();
        this.reconnectAttempts.clear();
    }
}

// Export for use in other modules
window.SSEClient = SSEClient;
```

## 6. Error Handling and Fallback

### 6.1 Graceful Degradation
- **Primary**: WebSocket connections
- **Fallback**: Server-Sent Events
- **Secondary Fallback**: Polling
- **Final Fallback**: Push notifications

### 6.2 Error Recovery
- **Connection Errors**: Automatic reconnection with exponential backoff
- **Authentication Errors**: Redirect to login
- **Server Errors**: Retry with increasing delays
- **Network Errors**: Switch to polling mode

This WebSocket/SSE implementation provides comprehensive real-time communication alternatives to Firebase while maintaining all functionality and improving reliability. 