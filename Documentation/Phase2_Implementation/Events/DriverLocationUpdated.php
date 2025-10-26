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