<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventLocation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'name',
        'type',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'latitude',
        'longitude',
        'capacity',
        'room_number',
        'floor',
        'building',
        'directions',
        'parking_info',
        'accessibility_info',
        'virtual_meeting_url',
        'virtual_meeting_platform',
        'virtual_meeting_instructions',
        'contact_name',
        'contact_phone',
        'contact_email',
        'is_primary',
        'status'
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'capacity' => 'integer',
        'is_primary' => 'boolean'
    ];

    // Location Types
    const TYPE_PHYSICAL = 'physical';
    const TYPE_VIRTUAL = 'virtual';
    const TYPE_HYBRID = 'hybrid';

    // Location Status
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_PENDING = 'pending';
    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function event()
    {
        return $this->belongsTo(ChapterEvent::class, 'event_id');
    }

    public function images()
    {
        return $this->hasMany(LocationImage::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(LocationAmenity::class, 'location_amenity');
    }

    // Scopes
    public function scopePhysical($query)
    {
        return $query->where('type', self::TYPE_PHYSICAL);
    }

    public function scopeVirtual($query)
    {
        return $query->where('type', self::TYPE_VIRTUAL);
    }

    public function scopeHybrid($query)
    {
        return $query->where('type', self::TYPE_HYBRID);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    // Accessors & Mutators
    public function getFullAddressAttribute()
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country
        ]);

        return implode(', ', $parts);
    }

    public function getGoogleMapsUrlAttribute()
    {
        if (!$this->latitude || !$this->longitude) {
            return null;
        }

        return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
    }

    public function getIsVirtualAttribute()
    {
        return in_array($this->type, [self::TYPE_VIRTUAL, self::TYPE_HYBRID]);
    }

    public function getIsPhysicalAttribute()
    {
        return in_array($this->type, [self::TYPE_PHYSICAL, self::TYPE_HYBRID]);
    }

    // Methods
    public function makePrimary()
    {
        // Remove primary status from other locations
        self::where('event_id', $this->event_id)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);

        $this->update(['is_primary' => true]);
    }

    public function addImage($path, $description = null)
    {
        return $this->images()->create([
            'path' => $path,
            'description' => $description
        ]);
    }

    public function addAmenity($amenity_id)
    {
        return $this->amenities()->attach($amenity_id);
    }

    public function removeAmenity($amenity_id)
    {
        return $this->amenities()->detach($amenity_id);
    }

    // Static Methods
    public static function getTypes()
    {
        return [
            self::TYPE_PHYSICAL => 'Physical Location',
            self::TYPE_VIRTUAL => 'Virtual Meeting',
            self::TYPE_HYBRID => 'Hybrid (Physical + Virtual)'
        ];
    }

    public static function getStatuses()
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CANCELLED => 'Cancelled'
        ];
    }

    public static function getVirtualPlatforms()
    {
        return [
            'zoom' => 'Zoom',
            'teams' => 'Microsoft Teams',
            'meet' => 'Google Meet',
            'webex' => 'Cisco Webex',
            'gotomeeting' => 'GoToMeeting',
            'other' => 'Other'
        ];
    }

    public static function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta/2) * sin($lonDelta/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }
} 