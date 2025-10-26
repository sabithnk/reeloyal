<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContributionType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'min_amount',
        'max_amount',
        'settings'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'settings' => 'array'
    ];

    public function contributions()
    {
        return $this->hasMany(Contribution::class, 'type', 'code');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getTotalContributionsAttribute()
    {
        return $this->contributions()->count();
    }

    public function getTotalAmountAttribute()
    {
        return $this->contributions()->sum('amount');
    }

    public function getAverageAmountAttribute()
    {
        return $this->contributions()->avg('amount');
    }

    public function validateAmount($amount)
    {
        if ($this->min_amount && $amount < $this->min_amount) {
            return false;
        }

        if ($this->max_amount && $amount > $this->max_amount) {
            return false;
        }

        return true;
    }
} 