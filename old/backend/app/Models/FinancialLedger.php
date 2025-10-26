<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialLedger extends Model
{
    protected $fillable = [
        'transaction_id',
        'type',
        'amount',
        'currency',
        'source_entity_type',
        'source_entity_id',
        'destination_entity_type',
        'destination_entity_id',
        'status',
        'metadata',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    /**
     * Get the source entity (user, business, or system)
     */
    public function sourceEntity(): MorphTo
    {
        return $this->morphTo('source_entity');
    }

    /**
     * Get the destination entity (user, business, or system)
     */
    public function destinationEntity(): MorphTo
    {
        return $this->morphTo('destination_entity');
    }

    /**
     * Get the user who created the ledger entry
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the ledger entry
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope a query to only include entries of a specific type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include entries for a specific entity
     */
    public function scopeForEntity($query, $entityType, $entityId)
    {
        return $query->where(function ($query) use ($entityType, $entityId) {
            $query->where(function ($q) use ($entityType, $entityId) {
                $q->where('source_entity_type', $entityType)
                  ->where('source_entity_id', $entityId);
            })->orWhere(function ($q) use ($entityType, $entityId) {
                $q->where('destination_entity_type', $entityType)
                  ->where('destination_entity_id', $entityId);
            });
        });
    }

    /**
     * Scope a query to only include entries within a date range
     */
    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include entries with a specific status
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }
} 