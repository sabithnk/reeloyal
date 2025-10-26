<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReferralCode extends Model
{
    protected $fillable = [
        'user_id',
        'business_id',
        'code',
        'type',
        'is_active',
        'usage_count',
        'last_used_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime'
    ];

    // Code Types
    const TYPE_USER = 'user';
    const TYPE_BUSINESS = 'business';

    public static function getTypes(): array
    {
        return [
            self::TYPE_USER,
            self::TYPE_BUSINESS
        ];
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    // Scopes
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public function isUserCode(): bool
    {
        return $this->type === self::TYPE_USER;
    }

    public function isBusinessCode(): bool
    {
        return $this->type === self::TYPE_BUSINESS;
    }

    public function incrementUsage(): void
    {
        $this->usage_count++;
        $this->last_used_at = now();
        $this->save();
    }

    public function deactivate(): void
    {
        $this->is_active = false;
        $this->save();
    }

    public function reactivate(): void
    {
        $this->is_active = true;
        $this->save();
    }

    // Static Methods
    public static function generateUniqueCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public static function createForUser(User $user): self
    {
        return self::create([
            'user_id' => $user->id,
            'code' => self::generateUniqueCode(),
            'type' => self::TYPE_USER,
            'is_active' => true
        ]);
    }

    public static function createForBusiness(Business $business): self
    {
        return self::create([
            'business_id' => $business->id,
            'code' => self::generateUniqueCode(),
            'type' => self::TYPE_BUSINESS,
            'is_active' => true
        ]);
    }
} 