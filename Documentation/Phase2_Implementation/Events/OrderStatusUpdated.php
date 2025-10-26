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