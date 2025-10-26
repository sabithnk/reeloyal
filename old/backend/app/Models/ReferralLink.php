<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ReferralLink extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'referral_program_id',
        'code',
        'url',
        'clicks',
        'conversions',
        'is_active',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'clicks' => 'integer',
        'conversions' => 'integer',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function program()
    {
        return $this->belongsTo(ReferralProgram::class, 'referral_program_id');
    }

    public function events()
    {
        return $this->hasMany(ReferralEvent::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function rewards()
    {
        return $this->hasManyThrough(ReferralReward::class, ReferralEvent::class);
    }

    // Methods
    public static function generateUniqueCode()
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function generateUrl()
    {
        return config('app.url') . '/ref/' . $this->code;
    }

    public function trackClick($ipAddress = null, $userAgent = null)
    {
        $this->increment('clicks');

        return $this->events()->create([
            'event_type' => 'click',
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent
        ]);
    }

    public function trackConversion(User $referredUser, $eventData = [])
    {
        if (!$this->is_active) {
            return false;
        }

        $this->increment('conversions');

        $event = $this->events()->create([
            'user_id' => $referredUser->id,
            'event_type' => 'conversion',
            'event_data' => $eventData
        ]);

        // Calculate and create reward
        $reward = $this->program->calculateReward($this->user, $referredUser, $eventData);
        if ($reward) {
            ReferralReward::create([
                'referral_event_id' => $event->id,
                'user_id' => $this->user_id,
                'reward_type' => $reward['type'],
                'amount' => $reward['amount'],
                'currency' => $reward['currency'],
                'status' => 'pending',
                'metadata' => [
                    'expiry_days' => $reward['expiry_days']
                ]
            ]);
        }

        return $event;
    }

    public function getConversionRate()
    {
        if ($this->clicks === 0) {
            return 0;
        }

        return ($this->conversions / $this->clicks) * 100;
    }

    public function getTotalRewards()
    {
        return $this->events()
            ->where('event_type', 'conversion')
            ->whereHas('reward', function ($query) {
                $query->where('status', 'paid');
            })
            ->with('reward')
            ->get()
            ->sum(function ($event) {
                return $event->reward->amount;
            });
    }

    public function getPendingRewards()
    {
        return $this->events()
            ->where('event_type', 'conversion')
            ->whereHas('reward', function ($query) {
                $query->where('status', 'pending');
            })
            ->with('reward')
            ->get()
            ->sum(function ($event) {
                return $event->reward->amount;
            });
    }
} 