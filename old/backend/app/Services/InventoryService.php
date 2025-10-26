<?php

namespace App\Services;

use App\Models\Warehouse;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    /**
     * Create a new warehouse
     */
    public function createWarehouse(array $data)
    {
        return DB::transaction(function () use ($data) {
            return Warehouse::create($data);
        });
    }

    /**
     * Update an existing warehouse
     */
    public function updateWarehouse($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $warehouse = Warehouse::findOrFail($id);
            $warehouse->update($data);
            return $warehouse;
        });
    }

    /**
     * Add inventory item to warehouse
     */
    public function addInventoryItem(array $data)
    {
        return DB::transaction(function () use ($data) {
            $item = InventoryItem::create($data);
            
            // Create initial stock movement
            StockMovement::create([
                'warehouse_id' => $data['warehouse_id'],
                'inventory_item_id' => $item->id,
                'type' => 'in',
                'quantity' => $data['quantity'],
                'reference_type' => 'initial',
                'reference_id' => $item->id,
                'notes' => 'Initial stock',
                'created_by' => auth()->id()
            ]);

            return $item;
        });
    }

    /**
     * Update inventory item
     */
    public function updateInventoryItem($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $item = InventoryItem::findOrFail($id);
            $item->update($data);
            return $item;
        });
    }

    /**
     * Record stock movement
     */
    public function recordStockMovement(array $data)
    {
        return DB::transaction(function () use ($data) {
            $movement = StockMovement::create($data);
            
            // Update inventory item quantity
            $item = InventoryItem::findOrFail($data['inventory_item_id']);
            
            if ($data['type'] === 'in') {
                $item->quantity += $data['quantity'];
            } elseif ($data['type'] === 'out') {
                $item->quantity -= $data['quantity'];
            }
            
            $item->save();
            
            return $movement;
        });
    }

    /**
     * Transfer stock between warehouses
     */
    public function transferStock($fromWarehouseId, $toWarehouseId, $inventoryItemId, $quantity, $notes = null)
    {
        return DB::transaction(function () use ($fromWarehouseId, $toWarehouseId, $inventoryItemId, $quantity, $notes) {
            // Record stock out from source warehouse
            $outMovement = StockMovement::create([
                'warehouse_id' => $fromWarehouseId,
                'inventory_item_id' => $inventoryItemId,
                'type' => 'out',
                'quantity' => $quantity,
                'reference_type' => 'transfer',
                'reference_id' => null,
                'notes' => $notes ?? 'Stock transfer out',
                'created_by' => auth()->id()
            ]);

            // Record stock in to destination warehouse
            $inMovement = StockMovement::create([
                'warehouse_id' => $toWarehouseId,
                'inventory_item_id' => $inventoryItemId,
                'type' => 'in',
                'quantity' => $quantity,
                'reference_type' => 'transfer',
                'reference_id' => $outMovement->id,
                'notes' => $notes ?? 'Stock transfer in',
                'created_by' => auth()->id()
            ]);

            return [
                'out_movement' => $outMovement,
                'in_movement' => $inMovement
            ];
        });
    }

    /**
     * Get inventory levels for a warehouse
     */
    public function getWarehouseInventory($warehouseId)
    {
        return InventoryItem::with(['product'])
            ->where('warehouse_id', $warehouseId)
            ->get();
    }

    /**
     * Get low stock items
     */
    public function getLowStockItems($warehouseId = null)
    {
        $query = InventoryItem::with(['product', 'warehouse'])
            ->where('quantity', '<=', DB::raw('reorder_point'));

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return $query->get();
    }

    /**
     * Get inventory movement history
     */
    public function getInventoryHistory($inventoryItemId, $startDate = null, $endDate = null)
    {
        $query = StockMovement::with(['warehouse', 'createdBy'])
            ->where('inventory_item_id', $inventoryItemId);

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }
} 