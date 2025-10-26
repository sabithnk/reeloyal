<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VCardAnalytics extends Model
{
    use HasFactory;

    protected $fillable = [
        'vcard_id',
        'event_type',
        'ip_address',
        'user_agent',
        'referrer',
        'location',
        'device_type',
        'platform',
        'browser',
        'metadata'
    ];

    protected $casts = [
        'location' => 'array',
        'metadata' => 'array'
    ];

    // Event types
    const EVENT_VIEW = 'view';
    const EVENT_CLICK = 'click';
    const EVENT_SHARE = 'share';
    const EVENT_DOWNLOAD = 'download';

    // Relationships
    public function vcard()
    {
        return $this->belongsTo(VCard::class);
    }

    // Scopes
    public function scopeViews($query)
    {
        return $query->where('event_type', self::EVENT_VIEW);
    }

    public function scopeClicks($query)
    {
        return $query->where('event_type', self::EVENT_CLICK);
    }

    public function scopeShares($query)
    {
        return $query->where('event_type', self::EVENT_SHARE);
    }

    public function scopeDownloads($query)
    {
        return $query->where('event_type', self::EVENT_DOWNLOAD);
    }
} 