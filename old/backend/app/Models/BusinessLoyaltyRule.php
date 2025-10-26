<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessLoyaltyRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'rule_type',
        'earning_rate',
        'minimum_purchase',
        'maximum_points',
        'applicable_categories',
        'excluded_categories',
        'bonus_rules',
        'is_active',
        'start_date',
        'end_date'
    ];

    protected $casts = [
        'earning_rate' => 'decimal:2',
        'minimum_purchase' => 'decimal:2',
        'maximum_points' => 'decimal:2',
        'applicable_categories' => 'array',
        'excluded_categories' => 'array',
        'bonus_rules' => 'array',
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime'
    ];

    // Rule types
    const TYPE_PURCHASE = 'purchase';
    const TYPE_REFERRAL = 'referral';
    const TYPE_FIRST_PURCHASE = 'first_purchase';
    const TYPE_BIRTHDAY = 'birthday';
    const TYPE_ANNIVERSARY = 'anniversary';
    const TYPE_SPECIAL_EVENT = 'special_event';

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    public function scopeForCategory($query, $category)
    {
        return $query->where(function ($q) use ($category) {
            $q->whereNull('applicable_categories')
                ->orWhereJsonContains('applicable_categories', $category);
        })->where(function ($q) use ($category) {
            $q->whereNull('excluded_categories')
                ->orWhereJsonDoesntContain('excluded_categories', $category);
        });
    }

    // Methods
    public function isActive()
    {
        if (!$this->is_active) return false;
        
        $now = now();
        if ($this->start_date && $now < $this->start_date) return false;
        if ($this->end_date && $now > $this->end_date) return false;
        
        return true;
    }

    public function calculatePoints($amount)
    {
        if (!$this->isActive()) return 0;
        if ($this->minimum_purchase && $amount < $this->minimum_purchase) return 0;

        $points = $amount * ($this->earning_rate / 100);
        
        if ($this->maximum_points) {
            $points = min($points, $this->maximum_points);
        }

        return $points;
    }

    public function isApplicableToCategory($category)
    {
        if (!empty($this->applicable_categories)) {
            return in_array($category, $this->applicable_categories);
        }

        if (!empty($this->excluded_categories)) {
            return !in_array($category, $this->excluded_categories);
        }

        return true;
    }

    public function getBonusPoints($basePoints, $context = [])
    {
        if (empty($this->bonus_rules)) return 0;

        $bonusPoints = 0;
        foreach ($this->bonus_rules as $rule) {
            if ($this->isBonusRuleApplicable($rule, $context)) {
                $bonusPoints += $basePoints * ($rule['multiplier'] ?? 0);
            }
        }

        return $bonusPoints;
    }

    protected function isBonusRuleApplicable($rule, $context)
    {
        if (!isset($rule['conditions'])) return true;

        foreach ($rule['conditions'] as $condition) {
            if (!$this->evaluateCondition($condition, $context)) {
                return false;
            }
        }

        return true;
    }

    protected function evaluateCondition($condition, $context)
    {
        $value = $context[$condition['field']] ?? null;
        
        switch ($condition['operator']) {
            case 'equals':
                return $value == $condition['value'];
            case 'not_equals':
                return $value != $condition['value'];
            case 'greater_than':
                return $value > $condition['value'];
            case 'less_than':
                return $value < $condition['value'];
            case 'in':
                return in_array($value, $condition['value']);
            case 'not_in':
                return !in_array($value, $condition['value']);
            default:
                return false;
        }
    }
} 