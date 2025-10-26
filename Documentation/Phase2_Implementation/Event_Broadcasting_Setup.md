# Event Broadcasting Setup: Phase 2 Implementation

## Overview
This document outlines the implementation of event broadcasting system to replace Firebase real-time features with Laravel-based solutions.

## 1. Laravel Echo Server Setup

### 1.1 Installation and Configuration

**Package Installation**:
```bash
# Install Laravel Echo Server
npm install -g laravel-echo-server

# Install Laravel Echo client
npm install --save laravel-echo pusher-js
```

**Configuration File**: `laravel-echo-server.json`
```json
{
    "authHost": "http://localhost",
    "authEndpoint": "/broadcasting/auth",
    "clients": [
        {
            "appId": "your-app-id",
            "key": "your-app-key"
        }
    ],
    "database": "redis",
    "databaseConfig": {
        "redis": {
            "host": "127.0.0.1",
            "port": "6379"
        }
    },
    "devMode": true,
    "host": null,
    "port": "6001",
    "protocol": "http",
    "socketio": {},
    "sslCertPath": "",
    "sslKeyPath": "",
    "sslCertChainPath": "",
    "sslPassphrase": "",
    "subscribers": {
        "http": true,
        "redis": true
    },
    "apiOriginAllow": {
        "allowCors": false,
        "allowOrigin": "",
        "allowMethods": "",
        "allowHeaders": ""
    }
}
```

### 1.2 Broadcasting Configuration

**File**: `config/broadcasting.php`
```php
'default' => env('BROADCAST_DRIVER', 'redis'),

'connections' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'default',
    ],
    
    'pusher' => [
        'driver' => 'pusher',
        'key' => env('PUSHER_APP_KEY'),
        'secret' => env('PUSHER_APP_SECRET'),
        'app_id' => env('PUSHER_APP_ID'),
        'options' => [
            'cluster' => env('PUSHER_APP_CLUSTER'),
            'encrypted' => true,
        ],
    ],
],
```

## 2. Event Classes Implementation

### 2.1 Order Events

**File**: `app/Events/OrderStatusUpdated.php`
```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $orderId;
    public $status;
    public $driverId;
    public $customerId;
    public $vendorId;
    public $data;

    public function __construct($orderId, $status, $driverId = null, $customerId = null, $vendorId = null, $data = [])
    {
        $this->orderId = $orderId;
        $this->status = $status;
        $this->driverId = $driverId;
        $this->customerId = $customerId;
        $this->vendorId = $vendorId;
        $this->data = $data;
    }

    public function broadcastOn()
    {
        $channels = [];
        
        if ($this->customerId) {
            $channels[] = new PrivateChannel('customer.' . $this->customerId);
        }
        
        if ($this->driverId) {
            $channels[] = new PrivateChannel('driver.' . $this->driverId);
        }
        
        if ($this->vendorId) {
            $channels[] = new PrivateChannel('vendor.' . $this->vendorId);
        }
        
        $channels[] = new Channel('order.' . $this->orderId);
        
        return $channels;
    }

    public function broadcastAs()
    {
        return 'order.status.updated';
    }

    public function broadcastWith()
    {
        return [
            'order_id' => $this->orderId,
            'status' => $this->status,
            'driver_id' => $this->driverId,
            'customer_id' => $this->customerId,
            'vendor_id' => $this->vendorId,
            'data' => $this->data,
            'timestamp' => now()->toISOString(),
        ];
    }
}
```

**File**: `app/Events/NewOrderAssigned.php`
```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewOrderAssigned implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $orderId;
    public $driverId;
    public $customerId;
    public $orderData;

    public function __construct($orderId, $driverId, $customerId, $orderData = [])
    {
        $this->orderId = $orderId;
        $this->driverId = $driverId;
        $this->customerId = $customerId;
        $this->orderData = $orderData;
    }

    public function broadcastOn()
    {
        return [
            new PrivateChannel('driver.' . $this->driverId),
            new PrivateChannel('customer.' . $this->customerId),
            new Channel('order.' . $this->orderId),
        ];
    }

    public function broadcastAs()
    {
        return 'order.assigned';
    }

    public function broadcastWith()
    {
        return [
            'order_id' => $this->orderId,
            'driver_id' => $this->driverId,
            'customer_id' => $this->customerId,
            'order_data' => $this->orderData,
            'timestamp' => now()->toISOString(),
        ];
    }
}
```

### 2.2 Driver Events

**File**: `app/Events/DriverLocationUpdated.php`
```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $driverId;
    public $latitude;
    public $longitude;
    public $orderId;
    public $data;

    public function __construct($driverId, $latitude, $longitude, $orderId = null, $data = [])
    {
        $this->driverId = $driverId;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->orderId = $orderId;
        $this->data = $data;
    }

    public function broadcastOn()
    {
        $channels = [
            new Channel('driver.location.' . $this->driverId),
        ];
        
        if ($this->orderId) {
            $channels[] = new Channel('order.' . $this->orderId);
        }
        
        return $channels;
    }

    public function broadcastAs()
    {
        return 'driver.location.updated';
    }

    public function broadcastWith()
    {
        return [
            'driver_id' => $this->driverId,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'order_id' => $this->orderId,
            'data' => $this->data,
            'timestamp' => now()->toISOString(),
        ];
    }
}
```

### 2.3 Notification Events

**File**: `app/Events/PushNotificationSent.php`
```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PushNotificationSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $title;
    public $body;
    public $data;
    public $platform;

    public function __construct($userId, $title, $body, $data = [], $platform = 'web')
    {
        $this->userId = $userId;
        $this->title = $title;
        $this->body = $body;
        $this->data = $data;
        $this->platform = $platform;
    }

    public function broadcastOn()
    {
        return [
            new PrivateChannel('user.' . $this->userId),
            new Channel('notifications'),
        ];
    }

    public function broadcastAs()
    {
        return 'notification.sent';
    }

    public function broadcastWith()
    {
        return [
            'user_id' => $this->userId,
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
            'platform' => $this->platform,
            'timestamp' => now()->toISOString(),
        ];
    }
}
```

## 3. Event Listeners Implementation

### 3.1 Order Event Listeners

**File**: `app/Listeners/ProcessOrderStatusUpdate.php`
```php
<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Models\OrderTracking;
use App\Models\RealTimeEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessOrderStatusUpdate implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderStatusUpdated $event)
    {
        // Update order tracking
        OrderTracking::where('order_id', $event->orderId)
            ->update([
                'status' => $event->status,
                'last_status_update' => now(),
            ]);

        // Create real-time event record
        RealTimeEvent::create([
            'event_type' => 'order_status_updated',
            'order_id' => $event->orderId,
            'user_id' => $event->customerId,
            'driver_id' => $event->driverId,
            'vendor_id' => $event->vendorId,
            'event_data' => [
                'status' => $event->status,
                'data' => $event->data,
            ],
            'priority' => 'high',
            'is_processed' => true,
        ]);
    }
}
```

### 3.2 Driver Event Listeners

**File**: `app/Listeners/ProcessDriverLocationUpdate.php`
```php
<?php

namespace App\Listeners;

use App\Events\DriverLocationUpdated;
use App\Models\DriverLocation;
use App\Models\RealTimeEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ProcessDriverLocationUpdate implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(DriverLocationUpdated $event)
    {
        // Update driver location
        DriverLocation::updateOrCreate(
            ['driver_id' => $event->driverId],
            [
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'location' => \DB::raw("POINT({$event->longitude}, {$event->latitude})"),
                'last_location_update' => now(),
            ]
        );

        // Create real-time event record
        RealTimeEvent::create([
            'event_type' => 'driver_location_updated',
            'driver_id' => $event->driverId,
            'order_id' => $event->orderId,
            'event_data' => [
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'data' => $event->data,
            ],
            'priority' => 'medium',
            'is_processed' => true,
        ]);
    }
}
```

## 4. Broadcasting Routes

**File**: `routes/channels.php`
```php
<?php

use Illuminate\Support\Facades\Broadcast;

// Customer channels
Broadcast::channel('customer.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Driver channels
Broadcast::channel('driver.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id && $user->role === 'driver';
});

// Vendor channels
Broadcast::channel('vendor.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id && $user->role === 'vendor';
});

// Order channels (public for order tracking)
Broadcast::channel('order.{orderId}', function ($user, $orderId) {
    // Check if user has access to this order
    $order = \App\Models\OrderTracking::where('order_id', $orderId)
        ->where(function($query) use ($user) {
            $query->where('customer_id', $user->id)
                  ->orWhere('driver_id', $user->id)
                  ->orWhere('vendor_id', $user->id);
        })->first();
    
    return $order !== null;
});

// Driver location channels
Broadcast::channel('driver.location.{driverId}', function ($user, $driverId) {
    // Only allow access to driver's own location or if user has order with this driver
    if ((int) $user->id === (int) $driverId) {
        return true;
    }
    
    // Check if user has an order with this driver
    $order = \App\Models\OrderTracking::where('driver_id', $driverId)
        ->where('customer_id', $user->id)
        ->where('is_active', true)
        ->first();
    
    return $order !== null;
});

// User notification channels
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Public notification channel
Broadcast::channel('notifications', function ($user) {
    return $user !== null;
});
```

## 5. Frontend Integration

### 5.1 JavaScript Client Setup

**File**: `resources/js/bootstrap.js`
```javascript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: false,
    wsHost: window.location.hostname,
    wsPort: 6001,
    forceTLS: false,
    disableStats: true,
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Authorization': 'Bearer ' + localStorage.getItem('auth_token'),
        },
    },
});
```

### 5.2 Real-time Event Listeners

**File**: `resources/js/realtime.js`
```javascript
// Order status updates
Echo.private(`customer.${userId}`)
    .listen('order.status.updated', (e) => {
        console.log('Order status updated:', e);
        updateOrderStatus(e.order_id, e.status, e.data);
    });

// Driver location updates
Echo.channel(`driver.location.${driverId}`)
    .listen('driver.location.updated', (e) => {
        console.log('Driver location updated:', e);
        updateDriverLocation(e.latitude, e.longitude);
    });

// Order assignments
Echo.private(`driver.${driverId}`)
    .listen('order.assigned', (e) => {
        console.log('New order assigned:', e);
        showNewOrderNotification(e.order_data);
    });

// Push notifications
Echo.private(`user.${userId}`)
    .listen('notification.sent', (e) => {
        console.log('Push notification:', e);
        showPushNotification(e.title, e.body, e.data);
    });
```

## 6. Performance Optimization

### 6.1 Event Batching
- Combine similar events to reduce broadcast frequency
- Implement event deduplication
- Use event priorities for processing order

### 6.2 Connection Management
- Implement connection pooling
- Set up connection limits per user
- Add heartbeat management

### 6.3 Caching Strategy
- Cache frequently accessed event data
- Implement Redis caching for real-time data
- Use query result caching

This event broadcasting setup provides a complete replacement for Firebase real-time features while maintaining all functionality and improving performance. 