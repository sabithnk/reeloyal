<?php

namespace App\Events;

use App\Models\OrderDispute;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderDisputeResolved implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $dispute;

    /**
     * Create a new event instance.
     */
    public function __construct(OrderDispute $dispute)
    {
        $this->dispute = $dispute;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('business.' . $this->dispute->order->business_id),
            new PrivateChannel('user.' . $this->dispute->user_id)
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'dispute' => $this->dispute->load(['order', 'user', 'resolver']),
            'message' => 'Order dispute has been resolved'
        ];
    }
} 