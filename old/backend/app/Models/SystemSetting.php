<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'scope_type', // universal, global, country, region, plan
        'scope_id', // country_id, region_id, plan_id
        'data_type', // string, integer, float, boolean, json
        'description',
        'is_public',
        'is_editable',
        'min_value',
        'max_value',
        'validation_rules',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'value' => 'json',
        'is_public' => 'boolean',
        'is_editable' => 'boolean',
        'min_value' => 'json',
        'max_value' => 'json',
        'validation_rules' => 'json'
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scope(): BelongsTo
    {
        return match($this->scope_type) {
            'country' => $this->belongsTo(Country::class, 'scope_id'),
            'region' => $this->belongsTo(Region::class, 'scope_id'),
            'plan' => $this->belongsTo(SubscriptionPlan::class, 'scope_id'),
            default => null
        };
    }
} 