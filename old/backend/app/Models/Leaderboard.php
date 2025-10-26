<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Leaderboard extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'metric',
        'context',
        'timeframe',
        'settings',
        'is_active',
        'refresh_frequency_minutes',
        'last_refreshed_at'
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'last_refreshed_at' => 'datetime'
    ];

    // Metrics
    const METRIC_TOTAL_TYFCB = 'total_tyfcb';
    const METRIC_REFERRALS = 'referrals';
    const METRIC_POINTS = 'points';
    const METRIC_ATTENDANCE = 'attendance';
    const METRIC_PURCHASE_VALUE = 'purchase_value';

    // Contexts
    const CONTEXT_GLOBAL = 'global';
    const CONTEXT_REGIONAL = 'regional';
    const CONTEXT_CHAPTER = 'chapter';

    // Timeframes
    const TIMEFRAME_DAILY = 'daily';
    const TIMEFRAME_WEEKLY = 'weekly';
    const TIMEFRAME_MONTHLY = 'monthly';
    const TIMEFRAME_ALL_TIME = 'all_time';

    public static function getMetrics()
    {
        return [
            self::METRIC_TOTAL_TYFCB,
            self::METRIC_REFERRALS,
            self::METRIC_POINTS,
            self::METRIC_ATTENDANCE,
            self::METRIC_PURCHASE_VALUE
        ];
    }

    public static function getContexts()
    {
        return [
            self::CONTEXT_GLOBAL,
            self::CONTEXT_REGIONAL,
            self::CONTEXT_CHAPTER
        ];
    }

    public static function getTimeframes()
    {
        return [
            self::TIMEFRAME_DAILY,
            self::TIMEFRAME_WEEKLY,
            self::TIMEFRAME_MONTHLY,
            self::TIMEFRAME_ALL_TIME
        ];
    }

    // Relationships
    public function entries()
    {
        return $this->hasMany(LeaderboardEntry::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfMetric($query, $metric)
    {
        return $query->where('metric', $metric);
    }

    public function scopeOfContext($query, $context)
    {
        return $query->where('context', $context);
    }

    public function scopeOfTimeframe($query, $timeframe)
    {
        return $query->where('timeframe', $timeframe);
    }

    // Methods
    public function isMetric($metric)
    {
        return $this->metric === $metric;
    }

    public function isContext($context)
    {
        return $this->context === $context;
    }

    public function isTimeframe($timeframe)
    {
        return $this->timeframe === $timeframe;
    }

    public function needsRefresh()
    {
        if (!$this->last_refreshed_at) {
            return true;
        }

        return now()->diffInMinutes($this->last_refreshed_at) >= $this->refresh_frequency_minutes;
    }

    public function markRefreshed()
    {
        $this->last_refreshed_at = now();
        $this->save();
    }

    public function getTopEntries($limit = 10)
    {
        return $this->entries()
            ->with(['user' => function ($query) {
                $query->select('id', 'name', 'pseudo_id', 'profile_picture_url');
            }])
            ->orderBy('rank')
            ->limit($limit)
            ->get();
    }

    public function getUserRank($userId)
    {
        return $this->entries()
            ->where('user_id', $userId)
            ->value('rank');
    }
} 