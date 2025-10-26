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