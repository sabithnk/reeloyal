<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'icon',
        'color',
        'is_active',
        'metadata'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array'
    ];

    /**
     * Get the events of this type
     */
    public function events()
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Scope a query to only include active event types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the formatted color
     */
    public function getFormattedColor(): string
    {
        return $this->color ?? '#000000';
    }

    /**
     * Get the formatted icon
     */
    public function getFormattedIcon(): string
    {
        return $this->icon ?? 'calendar';
    }
} 