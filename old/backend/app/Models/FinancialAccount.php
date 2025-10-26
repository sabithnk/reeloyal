<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialAccount extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'account_number',
        'account_type',
        'currency',
        'balance',
        'opening_balance',
        'opening_date',
        'status',
        'description',
        'is_company_account',
        'company_id',
        'chapter_id',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'opening_date' => 'datetime',
        'is_company_account' => 'boolean',
        'balance' => 'decimal:2',
        'opening_balance' => 'decimal:2'
    ];

    // Account Types
    const TYPE_BANK = 'bank';
    const TYPE_CASH = 'cash';
    const TYPE_CREDIT = 'credit';
    const TYPE_INVESTMENT = 'investment';
    const TYPE_OTHER = 'other';

    // Account Status
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_CLOSED = 'closed';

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
        return $this->hasMany(FinancialTransaction::class, 'account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getAccountTypeLabelAttribute()
    {
        return ucfirst($this->account_type);
    }

    public function getStatusLabelAttribute()
    {
        return ucfirst($this->status);
    }

    public function getFormattedBalanceAttribute()
    {
        return number_format($this->balance, 2);
    }

    public function getFormattedOpeningBalanceAttribute()
    {
        return number_format($this->opening_balance, 2);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeCompanyAccounts($query)
    {
        return $query->where('is_company_account', true);
    }

    public function scopeChapterAccounts($query)
    {
        return $query->where('is_company_account', false);
    }

    public function updateBalance()
    {
        $this->balance = $this->transactions()->sum('amount');
        $this->save();
    }
} 