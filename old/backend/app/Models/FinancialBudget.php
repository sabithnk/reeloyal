<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialBudget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'fiscal_year',
        'start_date',
        'end_date',
        'total_amount',
        'currency',
        'status',
        'description',
        'is_company_budget',
        'company_id',
        'chapter_id',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'approved_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'is_company_budget' => 'boolean'
    ];

    // Budget Status
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CLOSED = 'closed';

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function items()
    {
        return $this->hasMany(FinancialBudgetItem::class, 'budget_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getStatusLabelAttribute()
    {
        return ucfirst($this->status);
    }

    public function getFormattedTotalAmountAttribute()
    {
        return number_format($this->total_amount, 2);
    }

    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeCompanyBudgets($query)
    {
        return $query->where('is_company_budget', true);
    }

    public function scopeChapterBudgets($query)
    {
        return $query->where('is_company_budget', false);
    }

    public function approve(User $user)
    {
        $this->status = self::STATUS_APPROVED;
        $this->approved_by = $user->id;
        $this->approved_at = now();
        $this->save();
    }

    public function reject()
    {
        $this->status = self::STATUS_REJECTED;
        $this->save();
    }

    public function close()
    {
        $this->status = self::STATUS_CLOSED;
        $this->save();
    }

    public function getActualAmountAttribute()
    {
        return $this->items()->sum('actual_amount');
    }

    public function getVarianceAmountAttribute()
    {
        return $this->total_amount - $this->actual_amount;
    }

    public function getVariancePercentageAttribute()
    {
        if ($this->total_amount == 0) {
            return 0;
        }
        return ($this->variance_amount / $this->total_amount) * 100;
    }

    public function getFormattedActualAmountAttribute()
    {
        return number_format($this->actual_amount, 2);
    }

    public function getFormattedVarianceAmountAttribute()
    {
        return number_format($this->variance_amount, 2);
    }

    public function getFormattedVariancePercentageAttribute()
    {
        return number_format($this->variance_percentage, 2) . '%';
    }
} 