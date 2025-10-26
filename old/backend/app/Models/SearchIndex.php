<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SearchIndex extends Model
{
    protected $fillable = [
        'indexable_type',
        'indexable_id',
        'searchable_data',
        'last_indexed_at',
    ];

    protected $casts = [
        'searchable_data' => 'array',
        'last_indexed_at' => 'datetime',
    ];

    public function indexable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function indexModel(Model $model, array $searchableData)
    {
        return static::updateOrCreate(
            [
                'indexable_type' => get_class($model),
                'indexable_id' => $model->getKey(),
            ],
            [
                'searchable_data' => $searchableData,
                'last_indexed_at' => now(),
            ]
        );
    }
} 