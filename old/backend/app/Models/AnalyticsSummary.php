<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsSummary extends Model
{
    protected $fillable = [
        'summary_type',
        'entity_type',
        'entity_id',
        'period',
        'metrics',
        'calculated_at',
    ];

    protected $casts = [
        'metrics' => 'array',
        'calculated_at' => 'datetime',
    ];

    public static function getLatestSummary(string $type, string $entityType, ?int $entityId = null, string $period = 'daily'): ?self
    {
        $query = static::where('summary_type', $type)
            ->where('entity_type', $entityType)
            ->where('period', $period);

        if ($entityId) {
            $query->where('entity_id', $entityId);
        }

        return $query->latest('calculated_at')->first();
    }

    public static function storeSummary(string $type, string $entityType, ?int $entityId, string $period, array $metrics): self
    {
        return static::create([
            'summary_type' => $type,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'period' => $period,
            'metrics' => $metrics,
            'calculated_at' => now(),
        ]);
    }
} 