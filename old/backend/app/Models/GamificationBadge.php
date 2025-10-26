<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GamificationBadge extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'category',
        'points',
        'criteria',
        'icon_path',
        'status',
    ];

    protected $casts = [
        'points' => 'integer',
    ];

    public function awards()
    {
        return $this->hasMany(GamificationBadgeAward::class, 'badge_id');
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function getIconUrl()
    {
        return $this->icon_path
            ? Storage::disk('public')->url($this->icon_path)
            : null;
    }

    public function getAwardsCountAttribute()
    {
        return $this->awards()->count();
    }

    public function getPointsAwardedAttribute()
    {
        return $this->awards()->sum('points_earned');
    }

    public function getLastAwardedAttribute()
    {
        return $this->awards()->latest()->first()?->created_at;
    }

    public function awardTo(User $user, array $metadata = [])
    {
        if (!$this->isActive()) {
            return false;
        }

        // Check if user already has this badge
        if ($this->awards()->where('user_id', $user->id)->exists()) {
            return false;
        }

        return $this->awards()->create([
            'user_id' => $user->id,
            'points_earned' => $this->points,
            'metadata' => $metadata,
        ]);
    }
} 