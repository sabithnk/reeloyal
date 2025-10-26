<?php

namespace App\Services;

use App\Models\Order;
use App\Models\DeliveryPartner;
use App\Models\OrderStatus;
use App\Events\OrderStatusUpdated;
use App\Events\DeliveryPartnerAssigned;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class OrderTrackingService extends BaseService
{
    /**
     * Update order status and notify relevant parties
     */
    public function updateOrderStatus($orderId, $newStatus, $notes = null)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            $oldStatus = $order->status;

            // Update order status
            $order->status = $newStatus;
            $order->status_notes = $notes;
            $order->save();

            // Create status history record
            OrderStatus::create([
                'order_id' => $order->id,
                'status' => $newStatus,
                'notes' => $notes,
                'created_by' => auth()->id()
            ]);

            // Notify customer
            $order->customer->notify(new OrderStatusNotification($order, $newStatus));

            // Notify business if status is critical
            if (in_array($newStatus, ['cancelled', 'refunded', 'disputed'])) {
                $order->business->notify(new OrderStatusNotification($order, $newStatus));
            }

            // Dispatch event
            event(new OrderStatusUpdated($order, $oldStatus, $newStatus));

            DB::commit();

            return $order;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating order status: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Assign delivery partner to an order
     */
    public function assignDeliveryPartner($orderId, $deliveryPartnerId)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            $deliveryPartner = DeliveryPartner::findOrFail($deliveryPartnerId);

            // Validate delivery partner availability
            if (!$deliveryPartner->isAvailable()) {
                throw new Exception('Delivery partner is not available');
            }

            // Update order with delivery partner
            $order->delivery_partner_id = $deliveryPartnerId;
            $order->status = 'assigned_to_delivery';
            $order->save();

            // Create status history record
            OrderStatus::create([
                'order_id' => $order->id,
                'status' => 'assigned_to_delivery',
                'notes' => 'Assigned to delivery partner: ' . $deliveryPartner->name,
                'created_by' => auth()->id()
            ]);

            // Notify delivery partner
            $deliveryPartner->notify(new OrderStatusNotification($order, 'assigned_to_delivery'));

            // Notify customer
            $order->customer->notify(new OrderStatusNotification($order, 'assigned_to_delivery'));

            // Dispatch event
            event(new DeliveryPartnerAssigned($order, $deliveryPartner));

            DB::commit();

            return $order;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error assigning delivery partner: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update delivery partner location
     */
    public function updateDeliveryLocation($orderId, $latitude, $longitude)
    {
        try {
            $order = Order::findOrFail($orderId);
            
            if (!$order->delivery_partner_id) {
                throw new Exception('No delivery partner assigned to this order');
            }

            // Update delivery partner location
            $order->delivery_partner->update([
                'current_latitude' => $latitude,
                'current_longitude' => $longitude,
                'last_location_update' => now()
            ]);

            // Calculate ETA
            $eta = $this->calculateETA(
                $latitude,
                $longitude,
                $order->delivery_address->latitude,
                $order->delivery_address->longitude
            );

            // Update order ETA
            $order->estimated_delivery_time = now()->addMinutes($eta);
            $order->save();

            return [
                'eta' => $eta,
                'estimated_delivery_time' => $order->estimated_delivery_time
            ];

        } catch (Exception $e) {
            Log::error('Error updating delivery location: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get order tracking details
     */
    public function getOrderTracking($orderId)
    {
        try {
            $order = Order::with([
                'statusHistory',
                'deliveryPartner',
                'business',
                'deliveryAddress'
            ])->findOrFail($orderId);

            return [
                'order_id' => $order->id,
                'status' => $order->status,
                'status_history' => $order->statusHistory,
                'delivery_partner' => $order->deliveryPartner ? [
                    'id' => $order->deliveryPartner->id,
                    'name' => $order->deliveryPartner->name,
                    'phone' => $order->deliveryPartner->phone,
                    'current_location' => [
                        'latitude' => $order->deliveryPartner->current_latitude,
                        'longitude' => $order->deliveryPartner->current_longitude
                    ]
                ] : null,
                'business' => [
                    'id' => $order->business->id,
                    'name' => $order->business->name,
                    'address' => $order->business->address
                ],
                'delivery_address' => $order->deliveryAddress ? [
                    'address' => $order->deliveryAddress->address,
                    'latitude' => $order->deliveryAddress->latitude,
                    'longitude' => $order->deliveryAddress->longitude
                ] : null,
                'estimated_delivery_time' => $order->estimated_delivery_time
            ];

        } catch (Exception $e) {
            Log::error('Error getting order tracking: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Calculate ETA based on current location and destination
     */
    protected function calculateETA($currentLat, $currentLon, $destLat, $destLon)
    {
        // Calculate distance using Haversine formula
        $distance = $this->calculateDistance($currentLat, $currentLon, $destLat, $destLon);
        
        // Average speed in km/h (can be made dynamic based on traffic conditions)
        $averageSpeed = 30;
        
        // Calculate time in minutes
        $timeInHours = $distance / $averageSpeed;
        $timeInMinutes = $timeInHours * 60;
        
        // Add buffer time for traffic, stops, etc.
        $bufferMinutes = 10;
        
        return ceil($timeInMinutes + $bufferMinutes);
    }

    /**
     * Calculate distance between two points using Haversine formula
     */
    protected function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta/2) * sin($lonDelta/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }
} 