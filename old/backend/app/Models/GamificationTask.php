<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamificationTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'category',
        'points',
        'completion_criteria',
        'frequency',
        'status',
    ];

    protected $casts = [
        'points' => 'integer',
    ];

    public function completions(): HasMany
    {
        return $this->hasMany(GamificationTaskCompletion::class, 'task_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canBeCompletedBy(User $user): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $lastCompletion = $this->completions()
            ->where('user_id', $user->id)
            ->latest()
            ->first();

        if (!$lastCompletion) {
            return true;
        }

        switch ($this->frequency) {
            case 'once':
                return false;
            case 'daily':
                return $lastCompletion->created_at->diffInDays(now()) >= 1;
            case 'weekly':
                return $lastCompletion->created_at->diffInWeeks(now()) >= 1;
            case 'monthly':
                return $lastCompletion->created_at->diffInMonths(now()) >= 1;
            default:
                return false;
        }
    }

    public function getCompletionsCountAttribute()
    {
        return $this->completions()->count();
    }

    public function getPointsAwardedAttribute()
    {
        return $this->completions()->sum('points_earned');
    }

    public function getLastCompletionAttribute()
    {
        return $this->completions()->latest()->first()?->created_at;
    }

    public function getPointsFormattedAttribute()
    {
        return number_format($this->points);
    }
} 