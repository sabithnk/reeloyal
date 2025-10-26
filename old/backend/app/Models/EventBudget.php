<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EventBudget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'category',
        'description',
        'amount',
        'currency',
        'type',
        'status',
        'payment_method',
        'payment_reference',
        'payment_date',
        'approved_by',
        'approved_at',
        'notes',
        'receipt_path',
        'is_recurring',
        'recurrence_pattern'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'approved_at' => 'datetime',
        'is_recurring' => 'boolean',
        'recurrence_pattern' => 'array'
    ];

    // Budget Types
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';

    // Budget Categories
    const CATEGORY_REGISTRATION = 'registration';
    const CATEGORY_SPONSORSHIP = 'sponsorship';
    const CATEGORY_VENUE = 'venue';
    const CATEGORY_CATERING = 'catering';
    const CATEGORY_MATERIALS = 'materials';
    const CATEGORY_MARKETING = 'marketing';
    const CATEGORY_TRAVEL = 'travel';
    const CATEGORY_ACCOMMODATION = 'accommodation';
    const CATEGORY_EQUIPMENT = 'equipment';
    const CATEGORY_MISCELLANEOUS = 'miscellaneous';

    // Budget Status
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function event()
    {
        return $this->belongsTo(ChapterEvent::class, 'event_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transactions()
    {
        return $this->hasMany(BudgetTransaction::class);
    }

    // Scopes
    public function scopeIncome($query)
    {
        return $query->where('type', self::TYPE_INCOME);
    }

    public function scopeExpense($query)
    {
        return $query->where('type', self::TYPE_EXPENSE);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    // Accessors & Mutators
    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2) . ' ' . $this->currency;
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            self::STATUS_PENDING => 'warning',
            self::STATUS_APPROVED => 'info',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_PAID => 'success',
            self::STATUS_CANCELLED => 'secondary'
        ];

        return $badges[$this->status] ?? 'secondary';
    }

    public function getIsApprovedAttribute()
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function getIsPaidAttribute()
    {
        return $this->status === self::STATUS_PAID;
    }

    // Methods
    public function approve($user_id = null)
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $user_id ?? auth()->id(),
            'approved_at' => now()
        ]);
    }

    public function reject()
    {
        $this->update(['status' => self::STATUS_REJECTED]);
    }

    public function markAsPaid()
    {
        $this->update(['status' => self::STATUS_PAID]);
    }

    public function cancel()
    {
        $this->update(['status' => self::STATUS_CANCELLED]);
    }

    public function addTransaction($data)
    {
        return $this->transactions()->create($data);
    }

    // Static Methods
    public static function getTypes()
    {
        return [
            self::TYPE_INCOME => 'Income',
            self::TYPE_EXPENSE => 'Expense'
        ];
    }

    public static function getCategories()
    {
        return [
            self::CATEGORY_REGISTRATION => 'Registration Fees',
            self::CATEGORY_SPONSORSHIP => 'Sponsorship',
            self::CATEGORY_VENUE => 'Venue Rental',
            self::CATEGORY_CATERING => 'Catering',
            self::CATEGORY_MATERIALS => 'Materials & Supplies',
            self::CATEGORY_MARKETING => 'Marketing & Promotion',
            self::CATEGORY_TRAVEL => 'Travel Expenses',
            self::CATEGORY_ACCOMMODATION => 'Accommodation',
            self::CATEGORY_EQUIPMENT => 'Equipment Rental',
            self::CATEGORY_MISCELLANEOUS => 'Miscellaneous'
        ];
    }

    public static function getStatuses()
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_PAID => 'Paid',
            self::STATUS_CANCELLED => 'Cancelled'
        ];
    }

    public static function calculateTotalIncome($event_id)
    {
        return self::where('event_id', $event_id)
            ->where('type', self::TYPE_INCOME)
            ->where('status', self::STATUS_PAID)
            ->sum('amount');
    }

    public static function calculateTotalExpenses($event_id)
    {
        return self::where('event_id', $event_id)
            ->where('type', self::TYPE_EXPENSE)
            ->where('status', self::STATUS_PAID)
            ->sum('amount');
    }

    public static function calculateNetBalance($event_id)
    {
        return self::calculateTotalIncome($event_id) - self::calculateTotalExpenses($event_id);
    }
} 