<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SearchLog extends Model
{
    protected $fillable = [
        'user_id',
        'query',
        'scope',
        'filters',
        'result_count',
        'execution_time',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'filters' => 'array',
        'result_count' => 'integer',
        'execution_time' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
} 