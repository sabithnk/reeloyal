<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_number',
        'account_id',
        'type',
        'amount',
        'currency',
        'description',
        'transaction_date',
        'status',
        'reference_number',
        'category_id',
        'is_company_transaction',
        'company_id',
        'chapter_id',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at',
        'reconciled_at',
        'reconciled_by'
    ];

    protected $casts = [
        'transaction_date' => 'datetime',
        'approved_at' => 'datetime',
        'reconciled_at' => 'datetime',
        'amount' => 'decimal:2',
        'is_company_transaction' => 'boolean'
    ];

    // Transaction Types
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';
    const TYPE_TRANSFER = 'transfer';
    const TYPE_ADJUSTMENT = 'adjustment';

    // Transaction Status
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_RECONCILED = 'reconciled';
    const STATUS_CANCELLED = 'cancelled';

    public function account()
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }

    public function category()
    {
        return $this->belongsTo(FinancialCategory::class, 'category_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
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

    public function reconciler()
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getTypeLabelAttribute()
    {
        return ucfirst($this->type);
    }

    public function getStatusLabelAttribute()
    {
        return ucfirst($this->status);
    }

    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeReconciled($query)
    {
        return $query->where('status', self::STATUS_RECONCILED);
    }

    public function scopeCompanyTransactions($query)
    {
        return $query->where('is_company_transaction', true);
    }

    public function scopeChapterTransactions($query)
    {
        return $query->where('is_company_transaction', false);
    }

    public function approve(User $user)
    {
        $this->status = self::STATUS_APPROVED;
        $this->approved_by = $user->id;
        $this->approved_at = now();
        $this->save();

        // Update account balance
        $this->account->updateBalance();
    }

    public function reject()
    {
        $this->status = self::STATUS_REJECTED;
        $this->save();
    }

    public function reconcile(User $user)
    {
        $this->status = self::STATUS_RECONCILED;
        $this->reconciled_by = $user->id;
        $this->reconciled_at = now();
        $this->save();
    }

    public function cancel()
    {
        $this->status = self::STATUS_CANCELLED;
        $this->save();

        // Update account balance
        $this->account->updateBalance();
    }
} 