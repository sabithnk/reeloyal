<?php

namespace App\Traits;

use App\Models\Task;
use App\Models\Badge;
use App\Models\LuckyDraw;
use App\Models\UserTask;
use App\Models\UserBadge;
use App\Models\UserPoints;
use App\Models\LuckyDrawTicket;

trait HasGamification
{
    public function tasks()
    {
        return $this->hasMany(UserTask::class);
    }

    public function badges()
    {
        return $this->hasMany(UserBadge::class);
    }

    public function luckyDrawTickets()
    {
        return $this->hasMany(LuckyDrawTicket::class);
    }

    public function points()
    {
        return $this->hasMany(UserPoints::class);
    }

    public function getTotalPointsAttribute(): int
    {
        return $this->points()->sum('points');
    }

    public function getCompletedTasksCountAttribute(): int
    {
        return $this->tasks()->where('is_completed', true)->count();
    }

    public function getEarnedBadgesCountAttribute(): int
    {
        return $this->badges()->count();
    }

    public function getWonLuckyDrawsCountAttribute(): int
    {
        return $this->luckyDrawTickets()->where('is_winner', true)->count();
    }

    public function addPoints(int $points, string $sourceType, ?int $sourceId, string $description): void
    {
        $this->points()->create([
            'points' => $points,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'description' => $description
        ]);
    }

    public function hasEarnedBadge(Badge $badge): bool
    {
        return $this->badges()->where('badge_id', $badge->id)->exists();
    }

    public function getActiveTasks()
    {
        return Task::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->whereDoesntHave('userTasks', function ($query) {
                $query->where('user_id', $this->id)
                    ->where('is_completed', true);
            })
            ->get();
    }

    public function getActiveLuckyDraws()
    {
        return LuckyDraw::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->whereDoesntHave('tickets', function ($query) {
                $query->where('user_id', $this->id);
            })
            ->get();
    }

    public function canAccessGamification(): bool
    {
        return $this->hasRole('user') || $this->hasRole('admin');
    }
} 