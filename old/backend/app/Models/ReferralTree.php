<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralTree extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'referral_tree';

    protected $fillable = [
        'type',
        'user_id',
        'referrer_id',
        'business_id',
        'level',
        'is_verified',
        'is_mlm_eligible',
        'metadata',
        'verified_at',
        'last_activity_at'
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_mlm_eligible' => 'boolean',
        'metadata' => 'array',
        'verified_at' => 'datetime',
        'last_activity_at' => 'datetime'
    ];

    // Tree Types
    const TYPE_MAIN_APP = 'main_app';
    const TYPE_BUSINESS_SPECIFIC = 'business_specific';
    const TYPE_DYNAMIC = 'dynamic';

    public static function getTypes(): array
    {
        return [
            self::TYPE_MAIN_APP,
            self::TYPE_BUSINESS_SPECIFIC,
            self::TYPE_DYNAMIC
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function downline(): HasMany
    {
        return $this->hasMany(ReferralTree::class, 'referrer_id', 'user_id')
            ->where('type', $this->type)
            ->when($this->business_id, function ($query) {
                $query->where('business_id', $this->business_id);
            });
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOfBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeOfLevel($query, int $level)
    {
        return $query->where('level', $level);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeMlmEligible($query)
    {
        return $query->where('is_mlm_eligible', true);
    }

    public function isMainAppTree(): bool
    {
        return $this->type === self::TYPE_MAIN_APP;
    }

    public function isBusinessSpecificTree(): bool
    {
        return $this->type === self::TYPE_BUSINESS_SPECIFIC;
    }

    public function isDynamicTree(): bool
    {
        return $this->type === self::TYPE_DYNAMIC;
    }

    public function markAsVerified(): bool
    {
        if ($this->is_verified) {
            return false;
        }

        $this->is_verified = true;
        $this->verified_at = now();
        $this->save();

        return true;
    }

    public function checkMlmEligibility(): bool
    {
        if ($this->is_mlm_eligible) {
            return true;
        }

        // Count verified direct referrals
        $verifiedDirectReferrals = $this->downline()
            ->where('level', 1)
            ->verified()
            ->count();

        if ($verifiedDirectReferrals >= 2) {
            $this->is_mlm_eligible = true;
            $this->save();
            return true;
        }

        return false;
    }

    public function updateLastActivity(): void
    {
        $this->last_activity_at = now();
        $this->save();
    }

    public function getDownlineCount(int $maxLevel = 10): int
    {
        return $this->downline()
            ->where('level', '<=', $maxLevel)
            ->count();
    }

    public function getVerifiedDownlineCount(int $maxLevel = 10): int
    {
        return $this->downline()
            ->where('level', '<=', $maxLevel)
            ->verified()
            ->count();
    }
} 