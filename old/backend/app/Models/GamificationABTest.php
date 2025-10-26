<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamificationABTest extends Model
{
    protected $fillable = [
        'name',
        'feature',
        'start_date',
        'end_date',
        'success_metric',
        'status',
        'winner_variant',
        'confidence',
        'improvement'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'confidence' => 'float',
        'improvement' => 'float'
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(GamificationABTestVariant::class, 'test_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(GamificationABTestResult::class, 'test_id');
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => 'success',
            'completed' => 'info',
            'cancelled' => 'danger',
            default => 'secondary'
        };
    }
} 