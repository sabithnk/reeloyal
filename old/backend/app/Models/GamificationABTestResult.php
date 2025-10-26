<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamificationABTestResult extends Model
{
    protected $fillable = [
        'test_id',
        'variant_id',
        'user_id',
        'successful',
        'metric_value'
    ];

    protected $casts = [
        'successful' => 'boolean',
        'metric_value' => 'float'
    ];

    public function test(): BelongsTo
    {
        return $this->belongsTo(GamificationABTest::class, 'test_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(GamificationABTestVariant::class, 'variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
} 