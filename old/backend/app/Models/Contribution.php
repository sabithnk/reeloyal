<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Contribution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'chapter_id',
        'member_id',
        'type',
        'amount',
        'payment_method',
        'payment_reference',
        'payment_date',
        'status',
        'notes',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime'
    ];

    protected $appends = [
        'type_label',
        'payment_method_label',
        'status_label',
        'formatted_amount'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($contribution) {
            $contribution->uuid = (string) Str::uuid();
        });
    }

    // Relationships
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function receipt()
    {
        return $this->hasOne(ContributionReceipt::class);
    }

    public function contributionType()
    {
        return $this->belongsTo(ContributionType::class, 'type', 'code');
    }

    // Query Scopes
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeOfPaymentMethod($query, $method)
    {
        return $query->where('payment_method', $method);
    }

    public function scopeBetweenDates($query, $startDate, $endDate)
    {
        return $query->whereBetween('payment_date', [$startDate, $endDate]);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('payment_reference', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhereHas('member', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
        });
    }

    // Attributes
    public function getTypeLabelAttribute()
    {
        return match($this->type) {
            'membership_fee' => 'Membership Fee',
            'donation' => 'Donation',
            'event_fee' => 'Event Fee',
            'project_fee' => 'Project Fee',
            'other' => 'Other',
            default => 'Unknown'
        };
    }

    public function getPaymentMethodLabelAttribute()
    {
        return match($this->payment_method) {
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'credit_card' => 'Credit Card',
            'debit_card' => 'Debit Card',
            'mobile_payment' => 'Mobile Payment',
            'check' => 'Check',
            'other' => 'Other',
            default => 'Unknown'
        };
    }

    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'pending' => 'Pending',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'refunded' => 'Refunded',
            default => 'Unknown'
        };
    }

    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2);
    }

    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'pending' => 'warning',
            'completed' => 'success',
            'failed' => 'danger',
            'refunded' => 'info',
            default => 'secondary'
        };
    }

    // Methods
    public function canBeRefunded()
    {
        return $this->status === 'completed' && !$this->isRefunded();
    }

    public function isRefunded()
    {
        return $this->status === 'refunded';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function markAsCompleted()
    {
        if ($this->isCompleted()) {
            throw new \Exception('Contribution is already completed');
        }

        $this->update(['status' => 'completed']);
    }

    public function markAsFailed()
    {
        if ($this->isFailed()) {
            throw new \Exception('Contribution is already failed');
        }

        $this->update(['status' => 'failed']);
    }

    public function refund()
    {
        if (!$this->canBeRefunded()) {
            throw new \Exception('Contribution cannot be refunded');
        }

        $this->update(['status' => 'refunded']);
    }

    public function getContributionHistory()
    {
        return $this->with(['member', 'creator', 'updater'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getContributionTotals()
    {
        return [
            'total' => $this->sum('amount'),
            'completed' => $this->where('status', 'completed')->sum('amount'),
            'pending' => $this->where('status', 'pending')->sum('amount'),
            'failed' => $this->where('status', 'failed')->sum('amount'),
            'refunded' => $this->where('status', 'refunded')->sum('amount')
        ];
    }
} 