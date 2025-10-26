<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportTemplate extends Model
{
    protected $fillable = [
        'name',
        'description',
        'data_sources',
        'fields',
        'filters',
        'aggregations',
        'created_by',
        'is_public',
        'schedule_frequency',
        'schedule_recipients',
    ];

    protected $casts = [
        'data_sources' => 'array',
        'fields' => 'array',
        'filters' => 'array',
        'aggregations' => 'array',
        'is_public' => 'boolean',
        'schedule_recipients' => 'array',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getScheduleFrequencyAttribute($value)
    {
        return $value ? json_decode($value, true) : null;
    }

    public function setScheduleFrequencyAttribute($value)
    {
        $this->attributes['schedule_frequency'] = $value ? json_encode($value) : null;
    }
} 