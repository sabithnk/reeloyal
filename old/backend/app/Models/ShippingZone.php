<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingZone extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'countries',
        'states',
        'cities',
        'postal_codes',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'countries' => 'array',
        'states' => 'array',
        'cities' => 'array',
        'postal_codes' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the shipping rates for the zone.
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ShippingRate::class);
    }

    /**
     * Scope a query to only include active zones.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if an address is in this zone.
     */
    public function containsAddress($address)
    {
        if (!$this->is_active) {
            return false;
        }

        // Check country
        if ($this->countries && !in_array($address->country, $this->countries)) {
            return false;
        }

        // Check state
        if ($this->states && !in_array($address->state, $this->states)) {
            return false;
        }

        // Check city
        if ($this->cities && !in_array($address->city, $this->cities)) {
            return false;
        }

        // Check postal code
        if ($this->postal_codes) {
            $matches = false;
            foreach ($this->postal_codes as $pattern) {
                if (preg_match('/' . str_replace('*', '.*', $pattern) . '/', $address->postal_code)) {
                    $matches = true;
                    break;
                }
            }
            if (!$matches) {
                return false;
            }
        }

        return true;
    }
} 