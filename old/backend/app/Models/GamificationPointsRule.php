<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationPointsRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'action',
        'points',
        'type',
        'description',
        'conditions',
        'status',
    ];

    protected $casts = [
        'points' => 'integer',
        'conditions' => 'array',
    ];

    public function transactions()
    {
        return $this->hasMany(GamificationPointsTransaction::class, 'rule_id');
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function calculatePoints($baseValue = null)
    {
        switch ($this->type) {
            case 'fixed':
                return $this->points;
            case 'percentage':
                return $baseValue ? round(($baseValue * $this->points) / 100) : 0;
            case 'multiplier':
                return $baseValue ? round($baseValue * $this->points) : 0;
            default:
                return 0;
        }
    }
} 