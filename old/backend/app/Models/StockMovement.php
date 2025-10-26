<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockMovement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'inventory_item_id',
        'type', // in, out, transfer
        'quantity',
        'reference_type', // order, return, adjustment, transfer
        'reference_id',
        'notes',
        'created_by',
        'settings'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'settings' => 'array'
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
} 