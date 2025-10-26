<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'level',
        'name',
        'required_points',
        'benefits',
        'icon_path',
        'status',
    ];

    protected $casts = [
        'level' => 'integer',
        'required_points' => 'integer',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'level', 'level');
    }

    public function getIconUrlAttribute()
    {
        return $this->icon_path ? asset('storage/' . $this->icon_path) : null;
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function getNextLevel()
    {
        return static::where('level', '>', $this->level)
            ->orderBy('level')
            ->first();
    }

    public function getPreviousLevel()
    {
        return static::where('level', '<', $this->level)
            ->orderByDesc('level')
            ->first();
    }

    public function getPointsToNextLevel($currentPoints)
    {
        $nextLevel = $this->getNextLevel();
        if (!$nextLevel) {
            return 0;
        }
        return max(0, $nextLevel->required_points - $currentPoints);
    }

    public function getProgressPercentage($currentPoints)
    {
        $previousLevel = $this->getPreviousLevel();
        $nextLevel = $this->getNextLevel();

        if (!$nextLevel) {
            return 100;
        }

        $currentRange = $nextLevel->required_points - ($previousLevel ? $previousLevel->required_points : 0);
        $currentProgress = $currentPoints - ($previousLevel ? $previousLevel->required_points : 0);

        return min(100, max(0, round(($currentProgress / $currentRange) * 100)));
    }
} 