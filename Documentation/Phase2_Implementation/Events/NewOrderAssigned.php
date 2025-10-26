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