<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'parent_id',
        'description',
        'is_company_category',
        'company_id',
        'chapter_id',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'is_company_category' => 'boolean'
    ];

    // Category Types
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';
    const TYPE_TRANSFER = 'transfer';
    const TYPE_ADJUSTMENT = 'adjustment';

    public function parent()
    {
        return $this->belongsTo(FinancialCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(FinancialCategory::class, 'parent_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function transactions()
    {
        return $this->hasMany(FinancialTransaction::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getTypeLabelAttribute()
    {
        return ucfirst($this->type);
    }

    public function scopeIncome($query)
    {
        return $query->where('type', self::TYPE_INCOME);
    }

    public function scopeExpense($query)
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    public function scopeCompanyCategories($query)
    {
        return $query->where('is_company_category', true);
    }

    public function scopeChapterCategories($query)
    {
        return $query->where('is_company_category', false);
    }

    public function getTotalAmountAttribute()
    {
        return $this->transactions()->sum('amount');
    }

    public function getFormattedTotalAmountAttribute()
    {
        return number_format($this->total_amount, 2);
    }
} 