<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamificationPointsTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'rule_id',
        'points',
        'description',
        'metadata',
    ];

    protected $casts = [
        'points' => 'integer',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rule()
    {
        return $this->belongsTo(GamificationPointsRule::class, 'rule_id');
    }
} 