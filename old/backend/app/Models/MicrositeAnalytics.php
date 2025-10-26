<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MicrositeAnalytics extends Model
{
    use HasFactory;

    protected $fillable = [
        'microsite_id',
        'event_type',
        'page_path',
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
    const EVENT_PAGE_VIEW = 'page_view';
    const EVENT_CLICK = 'click';
    const EVENT_FORM_SUBMIT = 'form_submit';
    const EVENT_DOWNLOAD = 'download';

    // Relationships
    public function microsite()
    {
        return $this->belongsTo(Microsite::class);
    }

    // Scopes
    public function scopePageViews($query)
    {
        return $query->where('event_type', self::EVENT_PAGE_VIEW);
    }

    public function scopeClicks($query)
    {
        return $query->where('event_type', self::EVENT_CLICK);
    }

    public function scopeFormSubmissions($query)
    {
        return $query->where('event_type', self::EVENT_FORM_SUBMIT);
    }

    public function scopeDownloads($query)
    {
        return $query->where('event_type', self::EVENT_DOWNLOAD);
    }
} 