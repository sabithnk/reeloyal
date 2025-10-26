<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReferralEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'referral_link_id',
        'user_id',
        'event_type',
        'event_data',
        'ip_address',
        'user_agent',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'event_data' => 'array'
    ];

    // Relationships
    public function referralLink()
    {
        return $this->belongsTo(ReferralLink::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reward()
    {
        return $this->hasOne(ReferralReward::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Scopes
    public function scopeOfType($query, $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeClicks($query)
    {
        return $query->where('event_type', 'click');
    }

    public function scopeConversions($query)
    {
        return $query->where('event_type', 'conversion');
    }

    public function scopeRewards($query)
    {
        return $query->where('event_type', 'reward');
    }

    // Methods
    public function isClick()
    {
        return $this->event_type === 'click';
    }

    public function isConversion()
    {
        return $this->event_type === 'conversion';
    }

    public function isReward()
    {
        return $this->event_type === 'reward';
    }

    public function getEventData($key = null, $default = null)
    {
        if ($key === null) {
            return $this->event_data;
        }

        return $this->event_data[$key] ?? $default;
    }

    public function hasReward()
    {
        return $this->reward()->exists();
    }

    public function getRewardAmount()
    {
        return $this->reward ? $this->reward->amount : 0;
    }

    public function getDeviceInfo()
    {
        if (!$this->user_agent) {
            return null;
        }

        $userAgent = $this->user_agent;
        $deviceInfo = [
            'browser' => null,
            'os' => null,
            'device' => null
        ];

        // Browser detection
        if (preg_match('/MSIE/i', $userAgent)) {
            $deviceInfo['browser'] = 'Internet Explorer';
        } elseif (preg_match('/Firefox/i', $userAgent)) {
            $deviceInfo['browser'] = 'Firefox';
        } elseif (preg_match('/Chrome/i', $userAgent)) {
            $deviceInfo['browser'] = 'Chrome';
        } elseif (preg_match('/Safari/i', $userAgent)) {
            $deviceInfo['browser'] = 'Safari';
        } elseif (preg_match('/Opera/i', $userAgent)) {
            $deviceInfo['browser'] = 'Opera';
        }

        // OS detection
        if (preg_match('/windows|win32/i', $userAgent)) {
            $deviceInfo['os'] = 'Windows';
        } elseif (preg_match('/macintosh|mac os x/i', $userAgent)) {
            $deviceInfo['os'] = 'Mac';
        } elseif (preg_match('/linux/i', $userAgent)) {
            $deviceInfo['os'] = 'Linux';
        } elseif (preg_match('/android/i', $userAgent)) {
            $deviceInfo['os'] = 'Android';
        } elseif (preg_match('/iphone|ipad|ipod/i', $userAgent)) {
            $deviceInfo['os'] = 'iOS';
        }

        // Device detection
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', $userAgent)) {
            $deviceInfo['device'] = 'Tablet';
        } elseif (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
            $deviceInfo['device'] = 'Mobile';
        } else {
            $deviceInfo['device'] = 'Desktop';
        }

        return $deviceInfo;
    }

    public function getLocationInfo()
    {
        if (!$this->ip_address) {
            return null;
        }

        // In a real application, you would use a geolocation service
        // For example: MaxMind GeoIP2, IP-API, etc.
        // This is just a placeholder
        return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ];
    }
} 