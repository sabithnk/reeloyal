<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchConfiguration extends Model
{
    protected $fillable = [
        'key',
        'value',
        'description',
        'is_public',
    ];

    protected $casts = [
        'value' => 'array',
        'is_public' => 'boolean',
    ];

    public static function getValue(string $key, $default = null)
    {
        $config = static::where('key', $key)->first();
        return $config ? $config->value : $default;
    }

    public static function setValue(string $key, $value, string $description = null, bool $isPublic = false)
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'description' => $description,
                'is_public' => $isPublic,
            ]
        );
    }
} 