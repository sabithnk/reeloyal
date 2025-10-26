<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Table;
use App\Models\Order;
use App\Models\QRCode;
use App\Events\TableOccupied;
use App\Events\TableVacated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class DineInService extends BaseService
{
    protected $marketplaceService;

    public function __construct(MarketplaceService $marketplaceService)
    {
        $this->marketplaceService = $marketplaceService;
    }

    /**
     * Generate QR code for a table
     */
    public function generateTableQR($businessId, $tableId)
    {
        try {
            $business = Business::findOrFail($businessId);
            $table = Table::findOrFail($tableId);

            // Validate table belongs to business
            if ($table->business_id !== $business->id) {
                throw new Exception('Table does not belong to this business');
            }

            // Generate QR code data
            $qrData = [
                'business_id' => $business->id,
                'table_id' => $table->id,
                'type' => 'dine_in'
            ];

            // Create QR code record
            $qrCode = QRCode::create([
                'business_id' => $business->id,
                'table_id' => $table->id,
                'type' => 'dine_in',
                'data' => json_encode($qrData),
                'created_by' => auth()->id()
            ]);

            return [
                'qr_code_id' => $qrCode->id,
                'qr_data' => $qrData,
                'qr_image_url' => $this->generateQRImage($qrData)
            ];

        } catch (Exception $e) {
            Log::error('Error generating table QR code: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle QR code scan for dine-in
     */
    public function handleQRScan($qrData, $latitude, $longitude)
    {
        try {
            // Parse QR data
            $data = json_decode($qrData, true);
            
            if (!$data || !isset($data['business_id']) || !isset($data['table_id'])) {
                throw new Exception('Invalid QR code data');
            }

            // Validate business and table
            $business = Business::findOrFail($data['business_id']);
            $table = Table::findOrFail($data['table_id']);

            // Validate table belongs to business
            if ($table->business_id !== $business->id) {
                throw new Exception('Invalid table for this business');
            }

            // Validate geolocation
            $this->validateGeolocation($business, $latitude, $longitude);

            // Check if table is available
            if (!$this->isTableAvailable($table)) {
                throw new Exception('Table is currently occupied');
            }

            // Mark table as occupied
            $this->occupyTable($table);

            return [
                'business_id' => $business->id,
                'table_id' => $table->id,
                'menu_url' => $this->generateMenuUrl($business->id, $table->id)
            ];

        } catch (Exception $e) {
            Log::error('Error handling QR scan: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Place dine-in order
     */
    public function placeDineInOrder(array $data)
    {
        try {
            DB::beginTransaction();

            // Validate table availability
            $table = Table::findOrFail($data['table_id']);
            if (!$this->isTableAvailable($table)) {
                throw new Exception('Table is no longer available');
            }

            // Add table information to order data
            $data['delivery_type'] = 'dine_in';
            $data['table_id'] = $table->id;

            // Place order using marketplace service
            $order = $this->marketplaceService->placeOrder($data);

            // Mark table as occupied
            $this->occupyTable($table);

            DB::commit();

            return $order;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error placing dine-in order: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Handle bill splitting for dine-in orders
     */
    public function handleBillSplit($orderId, array $splitData)
    {
        try {
            DB::beginTransaction();

            $order = Order::findOrFail($orderId);
            
            // Validate order is dine-in
            if ($order->delivery_type !== 'dine_in') {
                throw new Exception('Bill splitting is only available for dine-in orders');
            }

            // Handle split using marketplace service
            $result = $this->marketplaceService->handleBillSplit($orderId, $splitData);

            DB::commit();

            return $result;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error handling bill split: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Mark table as occupied
     */
    protected function occupyTable(Table $table)
    {
        $table->status = 'occupied';
        $table->occupied_at = now();
        $table->save();

        event(new TableOccupied($table));
    }

    /**
     * Mark table as vacant
     */
    public function vacateTable(Table $table)
    {
        $table->status = 'available';
        $table->occupied_at = null;
        $table->save();

        event(new TableVacated($table));
    }

    /**
     * Check if table is available
     */
    protected function isTableAvailable(Table $table)
    {
        return $table->status === 'available';
    }

    /**
     * Validate geolocation for dine-in
     */
    protected function validateGeolocation(Business $business, $latitude, $longitude)
    {
        $distance = $this->calculateDistance(
            $latitude,
            $longitude,
            $business->latitude,
            $business->longitude
        );

        $maxDistance = config('marketplace.dine_in.max_distance');
        if ($distance > $maxDistance) {
            throw new Exception('You must be on premises to place a dine-in order');
        }
    }

    /**
     * Calculate distance between two points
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

    /**
     * Generate QR code image
     */
    protected function generateQRImage($data)
    {
        // Implementation depends on QR code generation library
        return route('qr.generate', ['data' => json_encode($data)]);
    }

    /**
     * Generate menu URL
     */
    protected function generateMenuUrl($businessId, $tableId)
    {
        return route('business.menu', [
            'business_id' => $businessId,
            'table_id' => $tableId
        ]);
    }
} 