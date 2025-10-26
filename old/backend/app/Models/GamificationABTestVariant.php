<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamificationABTestVariant extends Model
{
    protected $fillable = [
        'test_id',
        'name',
        'weight',
        'success_rate',
        'users_count'
    ];

    protected $casts = [
        'weight' => 'integer',
        'success_rate' => 'float',
        'users_count' => 'integer'
    ];

    public function test(): BelongsTo
    {
        return $this->belongsTo(GamificationABTest::class, 'test_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(GamificationABTestResult::class, 'variant_id');
    }
} 